<?php

namespace PGMB\Premium\Subscribers;

use PGMB\EventManagement\EventManager;
use PGMB\EventManagement\EventManagerAwareSubscriberInterface;
use PGMB\Premium\PostTypes\PostCampaign;
use PGMB\Premium\PostTypes\PostTypeAutoPostTemplate;
use WP_REST_Request;

class PremiumSubmitboxMetaSubscriber implements EventManagerAwareSubscriberInterface {

	private $enabled_post_types;
	private $checked_by_default;
	private $evergreen_enabled;

    private $event_manager;

	private $is_block_editor_submission;
	private $default_templates;


	public function __construct($enabled_post_types, $evergreen_enabled, $checked_by_default, $default_templates) {
		$this->enabled_post_types = $enabled_post_types;
		$this->checked_by_default = $checked_by_default;
		$this->evergreen_enabled = $evergreen_enabled;

		$this->default_templates = $default_templates;
	}

	public static function get_subscribed_hooks() {
		return [
			'post_submitbox_misc_actions'   => 'evergreen_content_checkbox',
            'save_post'                     => ['save_evergreen_status', 9, 3],
            'init'                          => 'register_meta'
		];
	}

	public function register_meta(){
	    register_meta( 'post', '_pgmb_is_evergreen',[
            'single'	=> true,
            'type'		=> 'boolean',
            'default'		=> $this->checked_by_default,
            'show_in_rest'	=> [
	            'schema' => array( //backward compatibility with pre WP 5.5
		            'type'  => 'boolean',
		            'default' => $this->checked_by_default,
	            ),
            ],
            'auth_callback'     => function () {
                return current_user_can( 'edit_posts' );
            }
        ]);
        register_meta('post', '_pgmb_ap_template_id', [
           'single' => true,
           'type'   => 'integer',
           'show_in_rest'  => true,
           'auth_callback' => function () {
                return current_user_can('edit_posts');
           }
        ]);

		foreach($this->enabled_post_types as $post_type) {
			//Check if the post type supports custom fields or the Block editor will throw an error
			if(!post_type_supports($post_type, 'custom-fields')){
				continue;
			}
			//add_filter("rest_pre_insert_{$post_type}", [$this, 'catch_rest_request'], 10, 2); //Todo: eventmanager aware interface
            $this->event_manager->add_callback("rest_pre_insert_{$post_type}", [$this, 'catch_rest_request'], 10, 2);
		}
    }



	public function catch_rest_request($prepared_post, WP_REST_Request $request){
		$this->is_block_editor_submission = $request->get_param("isGutenbergPost");
		return $prepared_post;
	}

    protected function template_dropdown_values(){
        $post_id = get_the_ID();
        $selected = get_post_meta($post_id, '_pgmb_ap_template_id', true);
        if(!$selected && is_array($this->default_templates) && array_key_exists(get_post_type(), $this->default_templates)){
            $selected = (int)$this->default_templates[get_post_type()];
        }
        $templates = get_posts([
            'numberposts'  => -1,
            'post_type' => PostTypeAutoPostTemplate::POST_TYPE,
            'orderby'   => 'title',
            'order'     => 'ASC'
        ]);
        echo '<option '.(!$selected ? 'selected="selected"' : '').'>'.__('Default auto-post template', 'post-to-google-my-business').'</option>';
        foreach($templates as $template){
            echo '<option value="'.$template->ID.'" '.selected($selected, $template->ID).'>'.(!empty($template->post_title) ? esc_html($template->post_title) : __('Untitled', 'post-to-google-my-business')).'</option>';
        }
    }

	public function evergreen_content_checkbox(){
		if(
            get_post_type() == PostCampaign::POST_TYPE ||
            !in_array(get_post_type(), $this->enabled_post_types)
        ){
			return;
		}

        ?>
        <input type="hidden" name="pgmb_classic_editor_submitted" value="1" />
        <?php
        if($this->evergreen_enabled) :
        ?>
            <div class="misc-pub-section misc-pub-section-last pgmb-evergreen-container">

                <label><input type="checkbox" id="pgmb-is-evergreen" value="1" name="pgmb_is_evergreen" <?php checked($this->is_evergreen_content_checked()); ?>/>
                    <?php _e('Add to evergreen content', 'post-to-google-my-business'); ?>
                </label>
            </div>
        <?php endif; ?>

        <div class="misc-pub-section misc-pub-section-last pgmb-aptemplate-container">
            <select name="pgmb_ap_template" id="pgmb-ap-template">
				<?php $this->template_dropdown_values(); ?>
            </select>
        </div>

		<?php
	}

	public function stored_value($post_id){
		return metadata_exists('post', $post_id, '_pgmb_is_evergreen');
	}

	public function is_evergreen_content_checked(){
		$current_screen = get_current_screen();
		$is_new_post = $current_screen->action === 'add';
		$post_id = get_the_ID();

		if(
            $is_new_post && $this->checked_by_default ||
            $this->stored_value($post_id) && get_post_meta($post_id, '_pgmb_is_evergreen', true)
        ){
		    return true;
		}
		return false;
	}

    public function save_template($post_id, $post){
	    if (
		    ! in_array( $post->post_type, $this->enabled_post_types ) || //If the auto-post shouldn't be performed for this post type
		    $this->is_block_editor_submission //Block editor saves the meta value on the fly
	    ) {
		    return;
	    } //Exit

        $template = false;

	    $saved_through_classic_editor = isset( $_REQUEST['pgmb_classic_editor_submitted'] );
        //$stored = metadata_exists('post', $post_id, '_pgmb_ap_template_id');
        //Fallback for posts created outside of the editor
        if(
	        !$saved_through_classic_editor &&
            array_key_exists($post->post_type, $this->default_templates)
        ){
            $template = (int)$this->default_templates[$post->post_type];
        }elseif(
            $saved_through_classic_editor &&
            isset($_REQUEST['pgmb_ap_template']) &&
            is_numeric($_REQUEST['pgmb_ap_template'])
        ){
            $template = (int)$_REQUEST['pgmb_ap_template'];
        }

        if($template){
	        update_post_meta($post_id, '_pgmb_ap_template_id', $template);
        }
    }

	public function save_evergreen_status($post_id, $post, $update) {
        $this->save_template($post_id, $post);
		if (
			! $this->evergreen_enabled ||
			! in_array( $post->post_type, $this->enabled_post_types ) || //If the auto-post shouldn't be performed for this post type
			$this->is_block_editor_submission //Block editor saves the meta value on the fly
		) {
			return;
		} //Exit

		$saved_through_classic_editor = isset( $_REQUEST['pgmb_classic_editor_submitted'] );
		$checked                      = isset( $_REQUEST['pgmb_is_evergreen'] ) && $_REQUEST['pgmb_is_evergreen'];

		$stored = $this->stored_value( $post_id );

		if (
			$saved_through_classic_editor && $checked ||
			! $saved_through_classic_editor && ! $stored && $this->checked_by_default
		) {
			update_post_meta( $post_id, '_pgmb_is_evergreen', true );
			return;
		}elseif($saved_through_classic_editor && !$checked){
			update_post_meta($post_id, '_pgmb_is_evergreen', false);
			return;
	    }elseif($stored){
            return;
        }

        update_post_meta($post_id, '_pgmb_is_evergreen', false);
	}

	public function set_event_manager( EventManager $event_manager ) {
		$this->event_manager = $event_manager;
	}
}

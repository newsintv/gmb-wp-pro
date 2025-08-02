<?php

namespace PGMB\Premium\Admin;

use PGMB\Admin\AdminPage;
use PGMB\Premium\PostTypes\PostTypeAutoPostTemplate;
use PGMB\Vendor\Cron\CronExpression;
use RuntimeException;

class PremiumAdminPage extends AdminPage {
//	public function get_settings_sections() {
//		$sections = parent::get_settings_sections();
//
//		$misc = array_pop($sections);
//
//		$sections[] = [
//			'id'    => 'pgmb_evergreen_settings',
//			'title' => __('Evergreen content', 'post-to-google-my-business')
//		];
//
////        $sections[] = [
////            'id'    => 'pgmb_permissions',
////            'title'     => __('User permissions', 'post-to-google-my-business'),
////        ];
//
//		$sections[] = $misc;
//
//		return $sections;
//	}

	public function get_settings_fields() {
		$settings_fields = parent::get_settings_fields();

        $settings_fields['pgmb_evergreen_settings'] = [
            [
                'name'  => 'evergreen_enabled',
                'label' => __('Enable evergreen content', 'post-to-google-my-business'),
                'desc'  => __('Auto-publish random content -marked as evergreen- to GMB', 'post-to-google-my-business'),
                'type'  => 'checkbox'
            ],
            [
                'name'  => 'evergreen_default',
                'label' => __('Evergreen by default', 'post-to-google-my-business'),
                'desc'  => __('Automatically mark new content as evergreen (checks evergreen checkbox by default when enabled)', 'post-to-google-my-business'),
                'type' => 'checkbox'
            ],
            [
                'name'  => 'evergreen_schedule',
                'label' => __('Posting schedule', 'post-to-google-my-business'),
                'desc'  => __('Choose the interval at which the plugin will auto-post evergreen content', 'post-to-google-my-business'),
                'callback'  => [ $this, 'evergreen_schedule_callback'],
                'sanitize_callback' => [ $this, 'evergreen_schedule_validate']
            ],
	        [
		        'name'  => 'evergreen_loop',
		        'label' => __('Loop', 'post-to-google-my-business'),
		        'desc'  => __('If there is no unique content left in the queue, delete oldest posts and re-publish them', 'post-to-google-my-business'),
		        'type' => 'checkbox'
	        ],
        ];

        $settings_fields['mbp_quick_post_settings'] = array_merge($settings_fields['mbp_quick_post_settings'],
            [
                [
                    'name'  => 'post_type_default_templates',
                    'label' => __('Post type default template', 'post-to-google-my-business'),
                    'desc'  => __('Choose which auto-post template the post type should use by default'),
                    'callback'  => [ $this, 'post_type_template_callback'],
                    'sanitize_callback' => [$this, 'post_type_template_validate'],
                    'std'       => [],
                ]
            ]
        );

//        $settings_fields['pgmb_permissions'] = [
//	        [
//		        'name'  => 'role_caps',
//		        'label' => __('Role capabilities', 'post-to-google-my-business'),
//		        'desc'  => __('Choose what users with specific roles are able to do', 'post-to-google-my-business'),
//		        'callback'  => [ $this, 'role_caps_callback'],
//		        'sanitize_callback' => [$this, 'role_caps_validate'],
//                'default'   => [
//                    'administrator' => [
//                        'pgmb_manage_google_accounts',
//                        'pgmb_see_others_accounts',
//                    ],
//                    'editor'    => [
//	                    'pgmb_manage_google_accounts',
//	                    'pgmb_see_others_accounts',
//                    ],
//                    'author'    => [
//	                    'pgmb_manage_google_accounts',
//                    ]
//                ]
//	        ],
//        ];

		return $settings_fields;
	}

	public function evergreen_schedule_callback($args){
		$value = $this->settings_api->get_option($args['id'], $args['section'], $args['std']);
		$name = sprintf('%1$s[%2$s]', $args['section'], $args['id']);
		?>
		<div id="pgmb-evergreen-schedule"></div>
		<input type="hidden"
		       name="<?php echo $name; ?>"
		       id="pgmb-evergreen-schedule-value" data-default="0 12 * * 1"
		       value="<?php echo $value; ?>"/>
        <p class="description"><?php echo $args['desc']; ?></p>
		<?php
	}

	public function evergreen_schedule_validate($value){
        if(!$value || !CronExpression::isValidExpression($value)){
	        add_settings_error( 'pgmb_evergreen_settings', 'schedule_error', __('The chosen schedule is invalid', 'post-to-google-my-business') );
            return '0 12 * * 1';
        }

		$cron = CronExpression::factory( $value );

		//Fix for jQcron causing to repost every minute/hour
		if ( $cron->getExpression( CronExpression::MINUTE ) == '*' ) {
			$cron->setPart( CronExpression::MINUTE, '0' );
		}
		if ( $cron->getExpression( CronExpression::HOUR ) == '*' ){
			$cron->setPart(CronExpression::HOUR, '0');
		}

		try {
			$cron = CronExpression::factory( $value );
			$cron->getNextRunDate();
		} catch(RuntimeException $e) {
			add_settings_error( 'pgmb_evergreen_settings', 'schedule_error', __('The chosen schedule is impossible, make sure it doesn\'t resolve to an impossible date such as the 30th of February.', 'post-to-google-my-business') );
			return '0 12 * * 1';
		}

	    return $cron->getExpression();
	}

    protected function autopost_template_options($value){
	    $templates = get_posts([
		    'numberposts'  => -1,
		    'post_type' => PostTypeAutoPostTemplate::POST_TYPE,
		    'orderby'   => 'title',
		    'order'     => 'ASC'
	    ]);
	    echo '<option '.(!$value ? 'selected="selected"' : '').'>'.__('Default auto-post template', 'post-to-google-my-business').'</option>';
        foreach($templates as $template){
	        echo '<option value="'.$template->ID.'" '.selected($value, $template->ID).'>'.(!empty($template->post_title) ? esc_html($template->post_title) : __('Untitled', 'post-to-google-my-business')).'</option>';
        }
    }

    public function post_type_template_callback($args){
	    $value = (array)$this->settings_api->get_option($args['id'], $args['section'], $args['std']);
        $post_types = $this->settings_field_post_types();

        echo '<table>';

        foreach($post_types as $post_type => $label){
	        $name = sprintf('%1$s[%2$s][%3$s]', $args['section'], $args['id'], $post_type);
            $selected = array_key_exists($post_type, $value) ? $value[$post_type] : false;
            ?>
            <tr>
                <td><label for=""><?php echo $label; ?></label></td>
                <td>
                    <select name="<?php echo $name; ?>">
                        <?php $this->autopost_template_options($selected); ?>
                    </select>
                </td>
            </tr>
            <?php
        }

        echo '</table>';

    }

    public function cap_checkboxes($role_field_name, $role_field_values, $disabled){
        $available_caps = [
            'pgmb_manage_google_accounts'   => esc_html__('Manage Google account(s)', 'post-to-google-my-business'),
	        'pgmb_see_others_accounts'      => esc_html__('See Google accounts added by other users', 'post-to-google-my-business'),
        ];
        foreach($available_caps as $cap => $description){
            $checked = in_array($cap, $role_field_values);

            ?>
            <label><input type="checkbox" value="<?php echo $cap; ?>" name="<?php echo $role_field_name; ?>" <?php checked($checked).disabled($disabled); ?>><?php echo $description; ?></label>
            <br />
            <?php
        }
    }

    public function role_caps_callback($args){
	    $value = $this->settings_api->get_option($args['id'], $args['section'], $args['std']);
	    $name = sprintf('%1$s[%2$s]', $args['section'], $args['id']);
        $roles = get_editable_roles();

        foreach($roles as $role_name => $role_info){
            $role_field_name = "{$name}[{$role_name}][]";
            $role_field_values = isset($value[$role_name]) && is_array($value[$role_name]) ? $value[$role_name] : [];
            $disabled = $role_name == 'administrator';
            ?>
                <strong><?php echo $role_info['name']; ?></strong><br />
                <?php $this->cap_checkboxes($role_field_name, $role_field_values, $disabled); ?>
                <br /><br />
            <?php
        }

    }

    public function role_caps_validate($value){

        return $value;
    }

    public function post_type_template_validate($values){
        foreach($values as $key => $value){
            if(!is_numeric($value)){
                unset($values[$key]);
            }
        }

        return $values;
    }

}

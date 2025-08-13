<?php
//Speaker Taxonomy //

function register_speakers_taxonomy_for_tribe_events() {
	$labels = array(
		'name'              => _x('Speakers', 'taxonomy general name'),
		'singular_name'     => _x('Speaker', 'taxonomy singular name'),
		'search_items'      => __('Search Speakers'),
		'all_items'         => __('All Speakers'),
		'parent_item'       => __('Parent Speaker'),
		'parent_item_colon' => __('Parent Speaker:'),
		'edit_item'         => __('Edit Speaker'),
		'update_item'       => __('Update Speaker'),
		'add_new_item'      => __('Add New Speaker'),
		'new_item_name'     => __('New Speaker Name'),
		'menu_name'         => __('Speakers'),
	);

	$args = array(
		'hierarchical'      => false, // Set to true if you want category-like behavior
		'labels'            => $labels,
		'show_ui'           => true,
		'show_admin_column' => true,
		'rewrite'           => array('slug' => 'speaker'),
		'show_in_rest'      => true, // For Gutenberg/REST API support
	);

	register_taxonomy('speakers', array('tribe_events'), $args);
}
add_action('init', 'register_speakers_taxonomy_for_tribe_events');

// Add custom fields to Speaker taxonomy form
function add_speaker_custom_fields_form($term) {
	// Get current values
	$designation = get_term_meta($term->term_id, 'speaker_designation', true);
	$location    = get_term_meta($term->term_id, 'speaker_location', true);
	$image_id    = get_term_meta($term->term_id, 'speaker_featured_image', true);
	$link        = get_term_meta($term->term_id, 'speaker_registration_link', true); // NEW
	$image_url   = $image_id ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';
?>
<tr class="form-field">
	<th scope="row"><label for="speaker_designation">Designation</label></th>
	<td><input type="text" name="speaker_designation" id="speaker_designation" value="<?php echo esc_attr($designation); ?>"></td>
</tr>
<tr class="form-field">
	<th scope="row"><label for="speaker_location">Location</label></th>
	<td><input type="text" name="speaker_location" id="speaker_location" value="<?php echo esc_attr($location); ?>"></td>
</tr>
<tr class="form-field">
	<th scope="row"><label for="speaker_featured_image">Featured Image</label></th>
	<td>
		<input type="hidden" name="speaker_featured_image" id="speaker_featured_image" value="<?php echo esc_attr($image_id); ?>">
		<div id="speaker-image-preview">
			<?php echo $image_url ? '<img src="' . esc_url($image_url) . '" style="max-width:100px;">' : 'No image selected.'; ?>
		</div>
		<button class="button" id="upload_speaker_image_button">Upload Image</button>
	</td>
</tr>
<tr class="form-field">
	<th scope="row"><label for="speaker_registration_link">Registration Link</label></th>
	<td><input type="url" name="speaker_registration_link" id="speaker_registration_link" value="<?php echo esc_attr($link); ?>" placeholder="https://example.com"></td>
</tr>
<script>
	jQuery(document).ready(function($){
		$('#upload_speaker_image_button').on('click', function(e){
			e.preventDefault();
			var custom_uploader = wp.media({
				title: 'Choose Image',
				button: { text: 'Use this image' },
				multiple: false
			}).on('select', function() {
				var attachment = custom_uploader.state().get('selection').first().toJSON();
				$('#speaker_featured_image').val(attachment.id);
				$('#speaker-image-preview').html('<img src="'+attachment.url+'" style="max-width:100px;">');
			}).open();
		});
	});
</script>
<?php
}
add_action('speakers_edit_form_fields', 'add_speaker_custom_fields_form');
add_action('speakers_add_form_fields', 'add_speaker_custom_fields_form');

// Save custom fields for Speaker taxonomy
function save_speaker_custom_fields($term_id) {
	if (isset($_POST['speaker_designation'])) {
		update_term_meta($term_id, 'speaker_designation', sanitize_text_field($_POST['speaker_designation']));
	}
	if (isset($_POST['speaker_location'])) {
		update_term_meta($term_id, 'speaker_location', sanitize_text_field($_POST['speaker_location']));
	}
	if (isset($_POST['speaker_featured_image'])) {
		update_term_meta($term_id, 'speaker_featured_image', intval($_POST['speaker_featured_image']));
	}
	if (isset($_POST['speaker_registration_link'])) {
		update_term_meta($term_id, 'speaker_registration_link', esc_url_raw($_POST['speaker_registration_link']));
	}
}
add_action('edited_speakers', 'save_speaker_custom_fields', 10, 2);
add_action('created_speakers', 'save_speaker_custom_fields', 10, 2);

// Shortcode to display speakers for the next upcoming event
function display_upcoming_speaker($atts) {

	// Get the current time in WP timezone
	$now = current_time( 'timestamp' );

	// Set start_date to 1 second after today ends (so we skip today entirely)
	$start_date = date( 'Y-m-d 23:59:59', $now );

	// Query the next future event only, excluding recurring events
	$next_event = tribe_get_events( array(
		'posts_per_page' => 1,
		'start_date'     => $start_date,
		'orderby'        => 'event_date',
		'order'          => 'ASC',
		'hide_upcoming'  => false, // Make sure we see future events
		'hide_recurring' => true,  // Exclude recurring events - only show main events
	) );

	// No events found
	if (empty($next_event)) {
		return '<p>No upcoming event found.</p>';
	}

	$event_post = $next_event[0];

	// Get speakers for this event
	$speakers = get_the_terms($event_post->ID, 'speakers');
	if (!$speakers || is_wp_error($speakers)) {
		return '<p>No speaker found for the next event.</p>';
	}

	$output = '<section class="wp-block-group si-container community-speakers-section">';

	foreach ($speakers as $speaker) {
		// Fetch speaker details
		$designation = get_term_meta($speaker->term_id, 'speaker_designation', true);
		$location    = get_term_meta($speaker->term_id, 'speaker_location', true);
		$image_id    = get_term_meta($speaker->term_id, 'speaker_featured_image', true);
		$image_url   = $image_id ? wp_get_attachment_image_url($image_id, 'full') : '';
		$registration_link = get_term_meta($speaker->term_id, 'speaker_registration_link', true);
		// Event Date
		$event_date = tribe_get_start_date($event_post->ID, false, 'F j, Y');

		// Build speaker block
		$output .= '<div class="wp-block-columns">';
		$output .= '<div class="wp-block-column is-vertically-aligned-top">';
		$output .= '<p class="has-text-align-center">Upcoming Speaker</p>';

		if ($image_url) {
			$output .= '<figure class="wp-block-image aligncenter size-full"><img src="' . esc_url($image_url) . '" alt="' . esc_attr($speaker->name) . '"/></figure>';
		}

		$output .= '<p class="has-text-align-center"><span class="speaker-name">' . esc_html($speaker->name) . '</span>';
		if ($designation) {
			$output .= ', <span class="speaker-designation">' . esc_html($designation) . '</span>';
		}
		$output .= '</p>';

		if ($location) {
			$output .= '<p>' . esc_html($location) . '</p>';
		}

		$output .= '<p>' . esc_html($event_date) . '</p>';
		$output .= '<div class="wp-block-buttons power-speakers-bttn">';
		$output .= '<div class="wp-block-button is-style-theme-button">';
		$output .= '<a class="wp-block-button__link wp-element-button" href="' . esc_url($registration_link) . '" target="_blank" rel="noopener">I'm In! Register to Reserve Your Seat</a>';
		$output .= '</div></div>';

		$output .= '<p>Hear directly from leaders shaping St. Lucie County's future.</p>';

		$output .= '</div></div>';
	}

	$output .= '</section>';

	return $output;
}
add_shortcode('upcoming_speaker', 'display_upcoming_speaker');
?>
<?php
/**
 * Mailchimp API wrapper.
 *
 * Implements the CKN_Provider interface for Mailchimp Marketing API v3.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Mailchimp
 *
 * Mailchimp Marketing API v3 integration.
 */
class CKN_Mailchimp implements CKN_Provider {

	/**
	 * API key.
	 *
	 * @var string
	 */
	private string $api_key;

	/**
	 * Data center extracted from the API key (e.g. "us21").
	 *
	 * @var string
	 */
	private string $dc;

	/**
	 * Constructor.
	 *
	 * @param string $api_key Mailchimp API key (format: key-dc).
	 */
	public function __construct( string $api_key ) {
		$this->api_key = $api_key;

		// Mailchimp API keys end with -usXX (the data center).
		$parts    = explode( '-', $api_key );
		$this->dc = end( $parts );
	}

	/**
	 * Get the base URL for the Mailchimp API.
	 *
	 * @return string
	 */
	private function base_url(): string {
		return sprintf( 'https://%s.api.mailchimp.com/3.0', $this->dc );
	}

	/**
	 * Make an authenticated request to the Mailchimp API.
	 *
	 * @param string $endpoint API endpoint path (e.g. '/ping').
	 * @param array  $args     Optional. wp_remote_request args.
	 * @return array{success: bool, data: array, status_code: int} Parsed response.
	 */
	private function request( string $endpoint, array $args = array() ): array {
		$url = $this->base_url() . $endpoint;

		$defaults = array(
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( 'anystring:' . $this->api_key ),
				'Content-Type'  => 'application/json',
			),
			'timeout' => 15,
		);

		$args     = wp_parse_args( $args, $defaults );
		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			community_kit_log( 'Mailchimp API error: ' . $response->get_error_message(), 'error' );
			return array(
				'success'     => false,
				'data'        => array(),
				'status_code' => 0,
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = json_decode( wp_remote_retrieve_body( $response ), true );

		return array(
			'success'     => $status_code >= 200 && $status_code < 300,
			'data'        => is_array( $body ) ? $body : array(),
			'status_code' => $status_code,
		);
	}

	/**
	 * Test the API connection.
	 *
	 * @return bool True if the connection is valid.
	 */
	public function test_connection(): bool {
		$result = $this->request( '/ping' );
		return $result['success'];
	}

	/**
	 * Get the account name for display after connection test.
	 *
	 * @return string Account name, or empty string on failure.
	 */
	public function get_account_name(): string {
		$result = $this->request( '/' );

		if ( $result['success'] && isset( $result['data']['account_name'] ) ) {
			return $result['data']['account_name'];
		}

		return '';
	}

	/**
	 * Retrieve available audiences (lists).
	 *
	 * @return array<int, array{id: string, name: string, member_count: int}>
	 */
	public function get_lists(): array {
		$result = $this->request( '/lists?count=100&fields=lists.id,lists.name,lists.stats.member_count' );

		if ( ! $result['success'] || empty( $result['data']['lists'] ) ) {
			return array();
		}

		$lists = array();
		foreach ( $result['data']['lists'] as $list ) {
			$lists[] = array(
				'id'           => $list['id'],
				'name'         => $list['name'],
				'member_count' => $list['stats']['member_count'] ?? 0,
			);
		}

		return $lists;
	}

	/**
	 * Subscribe an email address to a list.
	 *
	 * Uses the "set subscriber" endpoint (PUT) so existing contacts
	 * are updated rather than triggering an error.
	 *
	 * @param string $email The subscriber's email.
	 * @param array  $args  Optional. Keys: first_name, last_name.
	 * @return bool True on success.
	 */
	public function subscribe( string $email, array $args = array() ): bool {
		$list_id       = CKN_Settings::get( 'list_id' );
		$subscriber_hash = md5( strtolower( $email ) );
		$endpoint      = sprintf( '/lists/%s/members/%s', $list_id, $subscriber_hash );

		$merge_fields = array();
		if ( ! empty( $args['first_name'] ) ) {
			$merge_fields['FNAME'] = sanitize_text_field( $args['first_name'] );
		}
		if ( ! empty( $args['last_name'] ) ) {
			$merge_fields['LNAME'] = sanitize_text_field( $args['last_name'] );
		}

		$body = array(
			'email_address' => $email,
			'status_if_new' => 'subscribed',
		);

		if ( ! empty( $merge_fields ) ) {
			$body['merge_fields'] = $merge_fields;
		}

		$result = $this->request( $endpoint, array(
			'method' => 'PUT',
			'body'   => wp_json_encode( $body ),
		) );

		if ( ! $result['success'] ) {
			community_kit_log(
				sprintf( 'Mailchimp subscribe failed for %s: HTTP %d', $email, $result['status_code'] ),
				'error'
			);
		}

		return $result['success'];
	}

	/**
	 * Retrieve sent campaigns for the archive.
	 *
	 * @param int $count  Number of campaigns.
	 * @param int $offset Pagination offset.
	 * @return array<int, array{id: string, title: string, date: string, preview_text: string, url: string}>
	 */
	public function get_campaigns( int $count, int $offset ): array {
		$endpoint = sprintf(
			'/campaigns?count=%d&offset=%d&status=sent&sort_field=send_time&sort_dir=DESC&fields=campaigns.id,campaigns.settings.title,campaigns.settings.preview_text,campaigns.send_time,campaigns.archive_url',
			$count,
			$offset
		);

		$result = $this->request( $endpoint );

		if ( ! $result['success'] || empty( $result['data']['campaigns'] ) ) {
			return array();
		}

		$campaigns = array();
		foreach ( $result['data']['campaigns'] as $campaign ) {
			$campaigns[] = array(
				'id'           => $campaign['id'],
				'title'        => $campaign['settings']['title'] ?? '',
				'date'         => $campaign['send_time'] ?? '',
				'preview_text' => $campaign['settings']['preview_text'] ?? '',
				'url'          => $campaign['archive_url'] ?? '',
			);
		}

		return $campaigns;
	}
}

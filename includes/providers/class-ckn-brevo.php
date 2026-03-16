<?php
/**
 * Brevo (Sendinblue) API wrapper.
 *
 * Implements the CKN_Provider interface for Brevo Contacts/Campaigns API v3.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Brevo
 *
 * Brevo API v3 integration.
 */
class CKN_Brevo implements CKN_Provider {

	/**
	 * API key.
	 *
	 * @var string
	 */
	private string $api_key;

	/**
	 * Base URL for the Brevo API.
	 *
	 * @var string
	 */
	private const BASE_URL = 'https://api.brevo.com/v3';

	/**
	 * Constructor.
	 *
	 * @param string $api_key Brevo API key.
	 */
	public function __construct( string $api_key ) {
		$this->api_key = $api_key;
	}

	/**
	 * Make an authenticated request to the Brevo API.
	 *
	 * @param string $endpoint API endpoint path (e.g. '/account').
	 * @param array  $args     Optional. wp_remote_request args.
	 * @return array{success: bool, data: array, status_code: int} Parsed response.
	 */
	private function request( string $endpoint, array $args = array() ): array {
		$url = self::BASE_URL . $endpoint;

		$defaults = array(
			'headers' => array(
				'api-key'      => $this->api_key,
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
			'timeout' => 15,
		);

		$args     = wp_parse_args( $args, $defaults );
		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			community_kit_log( 'Brevo API error: ' . $response->get_error_message(), 'error' );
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
		$result = $this->request( '/account' );
		return $result['success'];
	}

	/**
	 * Get the account name for display after connection test.
	 *
	 * @return string Account company name, or empty string on failure.
	 */
	public function get_account_name(): string {
		$result = $this->request( '/account' );

		if ( $result['success'] && isset( $result['data']['companyName'] ) ) {
			return $result['data']['companyName'];
		}

		return '';
	}

	/**
	 * Retrieve available lists.
	 *
	 * @return array<int, array{id: string, name: string, member_count: int}>
	 */
	public function get_lists(): array {
		$result = $this->request( '/contacts/lists?limit=50&offset=0' );

		if ( ! $result['success'] || empty( $result['data']['lists'] ) ) {
			return array();
		}

		$lists = array();
		foreach ( $result['data']['lists'] as $list ) {
			$lists[] = array(
				'id'           => (string) $list['id'],
				'name'         => $list['name'],
				'member_count' => $list['totalSubscribers'] ?? 0,
			);
		}

		return $lists;
	}

	/**
	 * Subscribe an email address to the selected list.
	 *
	 * Creates or updates the contact and adds them to the list.
	 *
	 * @param string $email The subscriber's email.
	 * @param array  $args  Optional. Keys: first_name, last_name.
	 * @return bool True on success.
	 */
	public function subscribe( string $email, array $args = array() ): bool {
		$list_id = CKN_Settings::get( 'list_id' );

		$attributes = array();
		if ( ! empty( $args['first_name'] ) ) {
			$attributes['FIRSTNAME'] = sanitize_text_field( $args['first_name'] );
		}
		if ( ! empty( $args['last_name'] ) ) {
			$attributes['LASTNAME'] = sanitize_text_field( $args['last_name'] );
		}

		$body = array(
			'email'            => $email,
			'listIds'          => array( (int) $list_id ),
			'updateEnabled'    => true,
		);

		if ( ! empty( $attributes ) ) {
			$body['attributes'] = $attributes;
		}

		$result = $this->request( '/contacts', array(
			'method' => 'POST',
			'body'   => wp_json_encode( $body ),
		) );

		// Brevo returns 201 for new contacts, 204 for updated contacts.
		if ( ! $result['success'] ) {
			// "Contact already exist" is a success case for us.
			if ( $result['status_code'] === 400 && str_contains( $result['data']['message'] ?? '', 'already exist' ) ) {
				return true;
			}

			community_kit_log(
				sprintf( 'Brevo subscribe failed for %s: HTTP %d', $email, $result['status_code'] ),
				'error'
			);
			return false;
		}

		return true;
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
			'/emailCampaigns?type=classic&status=sent&limit=%d&offset=%d&sort=desc',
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
				'id'           => (string) $campaign['id'],
				'title'        => $campaign['name'] ?? '',
				'date'         => $campaign['sentDate'] ?? '',
				'preview_text' => $campaign['previewText'] ?? '',
				'url'          => $campaign['shareLink'] ?? '',
			);
		}

		return $campaigns;
	}
}

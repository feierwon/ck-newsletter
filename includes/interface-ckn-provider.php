<?php
/**
 * Provider interface.
 *
 * All newsletter platform integrations implement this interface.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface CKN_Provider
 *
 * Common contract for Mailchimp, Brevo, and future providers.
 */
interface CKN_Provider {

	/**
	 * Test the API connection using the stored key.
	 *
	 * @return bool True if the connection is valid.
	 */
	public function test_connection(): bool;

	/**
	 * Retrieve available lists/audiences from the platform.
	 *
	 * @return array<int, array{id: string, name: string, member_count: int}> List of lists.
	 */
	public function get_lists(): array;

	/**
	 * Subscribe an email address to the selected list.
	 *
	 * @param string $email The subscriber's email address.
	 * @param array  $args  Optional. Additional subscriber data (first_name, last_name).
	 * @return bool True on success (including already-subscribed).
	 */
	public function subscribe( string $email, array $args = array() ): bool;

	/**
	 * Retrieve sent campaigns for the archive page.
	 *
	 * @param int $count  Number of campaigns to retrieve.
	 * @param int $offset Offset for pagination.
	 * @return array<int, array{id: string, title: string, date: string, preview_text: string, url: string}> Campaigns.
	 */
	public function get_campaigns( int $count, int $offset ): array;
}

<?php
/**
 * "Start next report" tests, run on a test site: wp eval-file tests/next.php [users]
 * With "users" (only on a test site you may add users to) it also runs the handler as two temporary Authors.
 * The new report carries the client, template, links and numbers; everything about one period and the review
 * starts again; the report it came from isn't changed. Cleans up after itself.
 *
 * @package RecapKit
 */

defined( 'ABSPATH' ) || exit;

$fail = 0;
$ok   = static function ( $cond, $what ) use ( &$fail ) {
	echo ( $cond ? '  ok   ' : '  FAIL ' ) . $what . "\n";
	$fail += $cond ? 0 : 1;
};
$made     = array();
$settings = get_option( 'recapkit_settings' );
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );

echo "next period\n";
foreach ( array(
	'November 2026'        => 'December 2026',
	'December 2026'        => 'January 2027',
	'nov 2026'             => 'Dec 2026',
	'May 2026'             => 'June 2026',
	'2026-09'              => '2026-10',
	'2026-12'              => '2027-01',
	'Q3 2026'              => 'Q4 2026',
	'Q4, 2026'             => 'Q1, 2027',
	'1-15 November 2026'   => '',
	'2026'                 => '',
	''                     => '',
) as $from => $to ) {
	$got = RecapKit_Reports::next_period( $from );
	$ok( $to === $got, "'$from' -> '$got'" );
}

echo "next report\n";
$type = static function ( $t, $id, $config ) {
	return array( 'id' => $id, 'type' => $t, 'label' => $t, 'config' => $config );
};
$def = array(
	'cover'    => 'Care report',
	'sections' => array(
		array(
			'id'     => 's1',
			'title'  => 'All',
			'blocks' => array(
				$type( 'text', 'b_text', array( 'default' => '<p>Standard opening</p>' ) ),
				$type( 'facts', 'b_facts', array( 'rows' => array( array( 'id' => 'plan', 'label' => 'Plan' ) ) ) ),
				$type( 'checklist', 'b_check', array( 'notes' => true, 'items' => array( array( 'id' => 'upd', 'label' => 'Updated' ) ) ) ),
				$type( 'table', 'b_table', array( 'columns' => array( array( 'id' => 'task', 'label' => 'Task' ) ) ) ),
				$type( 'metrics', 'b_metrics', array( 'metrics' => array( array( 'id' => 'load', 'label' => 'Load', 'better' => 'down' ), array( 'id' => 'seen', 'label' => 'Visits', 'better' => 'up' ) ) ) ),
				$type( 'links', 'b_links', array() ),
				$type( 'callout', 'b_call', array() ),
				$type( 'signoff', 'b_sign', array( 'parties' => array( array( 'id' => 'client', 'label' => 'Client' ) ) ) ),
				$type( 'code', 'b_code', array() ),
			),
		),
	),
);
$tid    = RecapKit_Templates::save( 0, 'Next test', $def, true );
$made[] = $tid;
$t      = RecapKit_Templates::get( $tid );
$rid    = wp_insert_post( array( 'post_type' => 'recapkit_report', 'post_status' => 'publish', 'post_title' => wp_slash( 'Acme \\ Co – November 2026' ) ) );
$made[] = $rid;
$values = array(
	'b_text'    => '<p>November text</p>',
	'b_facts'   => array( 'plan' => 'Gold \\ "plus"' ),
	'b_check'   => array( 'upd' => array( 's' => 'done', 'n' => 'fine' ) ),
	'b_table'   => array( array( 'task' => 'November task' ) ),
	'b_metrics' => array( 'load' => array( 'b' => '2.4', 'a' => '1.2' ), 'seen' => array( 'b' => '100', 'a' => '' ) ),
	'b_links'   => array( array( 't' => 'Docs', 'u' => 'https://example.com/docs' ) ),
	'b_call'    => 'November highlight',
	'b_sign'    => array( 'client' => array( 'name' => 'Sam', 'date' => '2026-11-30' ) ),
	'b_code'    => 'november code',
);
update_post_meta( $rid, RecapKit_Reports::META_TEMPLATE, $tid );
update_post_meta( $rid, RecapKit_Reports::META_DEF, wp_slash( array( 'name' => $t['name'], 'cover' => $t['cover'], 'sections' => $t['sections'] ) ) );
update_post_meta( $rid, RecapKit_Reports::META_VALUES, wp_slash( $values ) );
update_post_meta( $rid, RecapKit_Reports::META_DETAILS, array( 'client' => 'Acme', 'website' => 'https://acme.example', 'date' => '2026-11-30', 'period' => 'November 2026', 'prepared' => 'Studio' ) );
update_post_meta( $rid, RecapKit_Review::META, 'approved' );
update_post_meta( $rid, RecapKit_Review::LOG, array( array( 'action' => 'approve', 'user' => 1, 'time' => 1, 'note' => '' ) ) );
update_option( 'recapkit_settings', array_merge( (array) $settings, array( 'review' => true, 'approvers' => array() ) ) );

$snapshot = static function ( $id ) {
	clean_post_cache( $id );
	return md5( wp_json_encode( array( get_post( $id, ARRAY_A ), get_post_meta( $id ) ) ) );
};
$html   = static function ( $id ) {
	return RecapKit_PDF::render_html( RecapKit_Render::data( $id ) );
};
$before = $snapshot( $rid );
$sent   = $html( $rid );
$nid    = RecapKit_Reports::create_next( $rid );
$made[] = $nid;
$ok( is_int( $nid ) && $nid !== $rid, 'a new report' );
$d = RecapKit_Reports::details( $nid );
$v = RecapKit_Reports::values( $nid );
$ok( 'auto-draft' === get_post_status( $nid ), 'kept only once saved (auto-draft)' );
$ok( array( 'Acme', 'https://acme.example', 'Studio' ) === array( $d['client'], $d['website'], $d['prepared'] ), 'client details carried over' );
$ok( 'December 2026' === $d['period'] && wp_date( 'Y-m-d' ) === $d['date'], 'period moved on, date is today' );
$ok( 'Acme \\ Co – December 2026' === get_post_field( 'post_title', $nid, 'raw' ), 'period in the title moved on: ' . get_post_field( 'post_title', $nid, 'raw' ) );
$screen             = clone get_post( $nid );
$screen->post_title = ''; // what WordPress does to an auto-draft on its edit screen
RecapKit_Reports::show_next_title( $screen );
$ok( 'Acme \\ Co – December 2026' === $screen->post_title, 'that title shows on the edit screen before the first save' );
$ok( $tid === (int) get_post_meta( $nid, RecapKit_Reports::META_TEMPLATE, true ) && RecapKit_Reports::definition( $nid ) === RecapKit_Reports::definition( $rid ), 'template carried over' );
$ok( $values['b_links'] === $v['b_links'], 'links carried over' );
$ok( array( 'load' => array( 'b' => '1.2', 'a' => '' ) ) === $v['b_metrics'], 'after becomes before; with no after, the older before isn\'t passed off as last time\'s' );
$ok( '<p>Standard opening</p>' === trim( $v['b_text'] ), 'text back to the template default' );
$ok( ! array_intersect( array( 'b_facts', 'b_check', 'b_table', 'b_call', 'b_sign', 'b_code' ), array_keys( $v ) ), 'details, checklist, table, highlight, sign-off and code start empty' );
$ok( 'draft' === RecapKit_Review::status( $nid ) && '' === get_post_meta( $nid, RecapKit_Review::LOG, true ), 'approval and its log start again' );
$ok( RecapKit_Render::data( $nid )['draft'], 'watermark back until approved' );
$ok( $before === $snapshot( $rid ) && $sent === $html( $rid ) && 'approved' === RecapKit_Review::status( $rid ), 'the approved report is unchanged (post, meta and output)' );

echo "template changes\n";
$def2 = array( 'cover' => 'New cover', 'sections' => $t['sections'] );
$def2['sections'][0]['blocks'][5] = $type( 'text', 'b_links', array( 'default' => '' ) ); // same id, other type
RecapKit_Templates::save( $tid, 'Next test', $def2, true );
$nid2   = RecapKit_Reports::create_next( $rid );
$made[] = $nid2;
$ok( 'New cover' === RecapKit_Reports::definition( $nid2 )['cover'], 'an improved template is used' );
$ok( ! isset( RecapKit_Reports::values( $nid2 )['b_links'] ), 'a value isn\'t carried into a block of another type' );
RecapKit_Templates::save( $tid, 'Next test', $def2, false );
$nid3   = RecapKit_Reports::create_next( $rid );
$made[] = $nid3;
$ok( 'Care report' === RecapKit_Reports::definition( $nid3 )['cover'], 'template switched off: the report\'s own copy is used' );
$ok( $before === $snapshot( $rid ), 'the original is still unchanged' );

echo "titles\n";
$title = new ReflectionMethod( 'RecapKit_Reports', 'next_title' );
$title->setAccessible( true );
foreach ( array(
	array( 'Acme 2026-11', '2026-11', 'Acme 2026-12' ),
	array( 'Acme (November 2026)', 'November 2026', 'Acme (December 2026)' ),
	array( 'Acme 2026-11-30', '2026-11', '' ),
	array( 'Acme 2026-11 sent 2026-11-30', '2026-11', '' ),
	array( 'Acme 30 November 2026', 'November 2026', '' ),
	array( 'Acme 30th November 2026', 'November 2026', '' ),
	array( 'Acme 30. November 2026', 'November 2026', '' ),
	array( 'Acme care report', 'November 2026', '' ),
) as $case ) {
	$got = $title->invoke( null, $case[0], $case[1], RecapKit_Reports::next_period( $case[1] ) );
	$ok( $case[2] === $got, "'$case[0]' ($case[1]) -> '$got'" );
}

echo "monthly care starter\n";
$care   = RecapKit_Templates::save( 0, 'Care test', RecapKit_Templates::starter( 'care' ), true );
$made[] = $care;
$ct     = RecapKit_Templates::get( $care );
$cv     = array();
foreach ( $ct['sections'] as $section ) {
	foreach ( $section['blocks'] as $block ) {
		if ( 'facts' === $block['type'] ) {
			$cv[ $block['id'] ] = array_combine( wp_list_pluck( $block['config']['rows'], 'id' ), array( 'Old plan', 'Old hours 4.5 of 6', 'Old review date' ) );
		}
	}
}
$crid   = wp_insert_post( array( 'post_type' => 'recapkit_report', 'post_status' => 'publish', 'post_title' => 'Care' ) );
$made[] = $crid;
update_post_meta( $crid, RecapKit_Reports::META_TEMPLATE, $care );
update_post_meta( $crid, RecapKit_Reports::META_DEF, wp_slash( array( 'name' => $ct['name'], 'cover' => $ct['cover'], 'sections' => $ct['sections'] ) ) );
update_post_meta( $crid, RecapKit_Reports::META_VALUES, wp_slash( $cv ) );
update_post_meta( $crid, RecapKit_Reports::META_DETAILS, array( 'client' => 'Acme', 'period' => 'December 2026' ) );
$cnid   = RecapKit_Reports::create_next( $crid );
$made[] = $cnid;
$ok( false !== strpos( $html( $crid ), 'Old hours 4.5 of 6' ), 'the old report prints its hours' );
$ok( false === strpos( $html( $cnid ), 'Old ' ), 'the next report prints no old plan, hours or review date' );

echo "who sees it\n";
$action = static function ( $id ) {
	return isset( RecapKit_Reports::row_actions( array(), get_post( $id ) )['recapkit_next'] );
};
$ok( $action( $rid ), 'offered on a saved report' );
$ok( ! $action( $nid ), 'not on one that was never saved' );
wp_set_current_user( 0 );
$ok( ! $action( $rid ), 'not to someone who can\'t edit the report' );

echo "handler\n";
$users = array();
if ( ! in_array( 'users', (array) ( $args ?? array() ), true ) ) {
	echo "  skip handler checks (run with: users)\n";
} else {
	foreach ( array( 'owner', 'other' ) as $who ) {
		$users[ $who ] = wp_insert_user( array( 'user_login' => 'recapkit_next_' . $who . '_' . wp_rand(), 'user_pass' => wp_generate_password( 24 ), 'role' => 'author' ) );
	}
	$stop = static function ( $message ) {
		throw new RuntimeException( is_wp_error( $message ) ? $message->get_error_message() : (string) $message );
	};
	$die  = static function () use ( $stop ) {
		return $stop;
	};
	$go   = static function ( $location ) {
		throw new RuntimeException( 'redirect:' . $location );
	};
	add_filter( 'wp_die_handler', $die, 999 );
	add_filter( 'wp_redirect', $go, 0 );
	$count = static function () {
		return count( get_posts( array( 'post_type' => 'recapkit_report', 'post_status' => array( 'any', 'auto-draft', 'trash' ), 'numberposts' => -1, 'fields' => 'ids' ) ) );
	};
	$call  = static function ( $user, $id, $nonce = null ) {
		wp_set_current_user( $user );
		$_GET     = array( 'report' => (string) $id );
		$_REQUEST = array( '_wpnonce' => null === $nonce ? wp_create_nonce( 'recapkit_next_' . $id ) : $nonce );
		try {
			RecapKit_Reports::handle_next();
		} catch ( RuntimeException $e ) {
			return $e->getMessage();
		}
		return 'nothing happened';
	};
	$hid    = wp_insert_post( array( 'post_type' => 'recapkit_report', 'post_status' => 'publish', 'post_title' => 'Handler', 'post_author' => $users['owner'] ) );
	$made[] = $hid;
	$was    = $count();
	$got    = $call( $users['other'], $hid );
	$ok( false !== strpos( $got, 'view this report' ) && $was === $count(), 'another Author is refused, nothing created: ' . $got );
	$got = $call( $users['owner'], $hid, 'bad' );
	$ok( 0 !== strpos( $got, 'redirect:' ) && 'nothing happened' !== $got && $was === $count(), 'bad nonce refused, nothing created: ' . wp_strip_all_tags( $got ) );
	$got = $call( $users['owner'], $hid );
	preg_match( '/post=(\\d+)&action=edit&recapkit_next=1$/', $got, $m );
	$new = (int) ( $m[1] ?? 0 );
	$ok( $new && $was + 1 === $count() && $users['owner'] === (int) get_post_field( 'post_author', $new ), 'the report\'s own Author gets a new report and is sent to it' );
	if ( $new ) {
		$made[] = $new;
	}
	wp_trash_post( $hid );
	$was = $count();
	$got = $call( $users['owner'], $hid );
	$ok( false !== strpos( $got, 'in the Trash' ) && $was === $count(), 'trashed report: ' . $got );
	remove_filter( 'wp_die_handler', $die, 999 );
	remove_filter( 'wp_redirect', $go, 0 );
	$_GET     = array();
	$_REQUEST = array();
}

update_option( 'recapkit_settings', $settings );
require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ( $made as $id ) {
	wp_delete_post( $id, true );
}
foreach ( $users as $user ) {
	wp_delete_user( $user );
}
echo $fail ? "\n$fail FAILED\n" : "\nall passed\n";

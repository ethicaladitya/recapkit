<?php
/**
 * Functional tests, run on a test site: wp eval-file tests/flows.php [users]
 * Review flow, saving a report (with hostile input), template cleaning and import parsing. Cleans up after itself.
 * The review checks need an author and an editor: with "users" the test creates two temporary accounts and deletes
 * them at the end; without it, those checks are skipped. Only pass "users" on a test site you may add users to.
 *
 * @package RecapKit
 */

defined( 'ABSPATH' ) || exit;
require_once RECAPKIT_PATH . 'includes/class-recapkit-transfer.php';

$fail = 0;
$ok   = static function ( $cond, $what ) use ( &$fail ) {
	echo ( $cond ? '  ok   ' : '  FAIL ' ) . $what . "\n";
	$fail += $cond ? 0 : 1;
};
$made     = array();
$users    = array();
$settings = get_option( 'recapkit_settings' );
$admin    = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
$with_users = in_array( 'users', (array) ( $args ?? array() ), true );
foreach ( $with_users ? array( 'author', 'editor' ) : array() as $role ) {
	$users[ $role ] = wp_insert_user( array( 'user_login' => 'recapkit_test_' . $role . '_' . wp_rand(), 'user_pass' => wp_generate_password( 24 ), 'role' => $role ) );
}
$users += array( 'author' => $admin, 'editor' => $admin );

echo "template cleaning\n";
$def = RecapKit_Templates::sanitize(
	array(
		'cover'    => '<b>Cover</b><script>x</script>',
		'sections' => array(
			array(
				'id'     => 'dup',
				'title'  => 'One <img src=x onerror=alert(1)>',
				'blocks' => array(
					array( 'id' => 'dup', 'type' => 'text', 'label' => 'A' ),
					array( 'id' => 'details', 'type' => 'facts', 'label' => 'B', 'config' => array( 'rows' => array( array( 'label' => 'R' ), array( 'label' => '' ), 'junk' ) ) ),
					array( 'id' => 'x', 'type' => 'evil', 'label' => 'C' ),
					array( 'type' => 'links', 'config' => array( 'defaults' => array( array( 't' => 'bad', 'u' => 'javascript:alert(1)' ), array( 't' => 'ok', 'u' => 'https://example.com' ) ) ) ),
				),
			),
			'not a section',
		),
	)
);
$ids = array( $def['sections'][0]['id'] );
foreach ( $def['sections'][0]['blocks'] as $b ) {
	$ids[] = $b['id'];
}
$ok( count( $ids ) === count( array_unique( $ids ) ), 'ids made unique (' . implode( ',', $ids ) . ')' );
$ok( ! in_array( 'details', $ids, true ), 'reserved id "details" replaced' );
$ok( 3 === count( $def['sections'][0]['blocks'] ), 'unknown block type dropped' );
$ok( false === strpos( $def['cover'] . $def['sections'][0]['title'], '<' ), 'tags stripped from cover and title' );
$ok( 1 === count( $def['sections'][0]['blocks'][1]['config']['rows'] ), 'empty and junk rows dropped' );
$ok( array( array( 't' => 'ok', 'u' => 'https://example.com' ) ) === $def['sections'][0]['blocks'][2]['config']['defaults'], 'javascript: link dropped' );
$big = array( 'sections' => array_fill( 0, 50, array( 'title' => 'S', 'blocks' => array_fill( 0, 50, array( 'type' => 'text', 'label' => 'x' ) ) ) ) );
$big = RecapKit_Templates::sanitize( $big );
$ok( count( $big['sections'] ) <= 20 && RecapKit_Templates::block_count( $big ) <= 200, 'limits: ' . count( $big['sections'] ) . ' sections, ' . RecapKit_Templates::block_count( $big ) . ' blocks' );

echo "import parsing\n";
$ok( null === RecapKit_Transfer::parse( array( 'templates' => array() ) ), 'file without the format marker refused' );
$ok( null === RecapKit_Transfer::parse( 'string' ), 'non-object refused' );
$ok( null === RecapKit_Transfer::parse( array( 'format' => 'recapkit-templates', 'version' => 99, 'templates' => array() ) ), 'newer format version refused' );
$parsed = RecapKit_Transfer::parse(
	array(
		'format'    => 'recapkit-templates',
		'version'   => 1,
		'templates' => array(
			array( 'name' => '<script>alert(1)</script>Care', 'sections' => array( array( 'title' => 'S', 'blocks' => array( array( 'type' => 'text', 'label' => 'T' ) ) ) ) ),
			array( 'name' => 'No sections', 'sections' => array() ),
			array( 'name' => '', 'sections' => array( array( 'title' => 'S' ) ) ),
		),
	)
);
$ok( 1 === count( $parsed ) && 'Care' === $parsed[0]['name'], 'script stripped from name; empty templates skipped' );

echo "report save\n";
$tid    = RecapKit_Templates::save( 0, 'Flow test', RecapKit_Templates::starter( 'care' ), true );
$made[] = $tid;
$t      = RecapKit_Templates::get( $tid );
wp_set_current_user( $users['author'] );
$rid    = wp_insert_post( array( 'post_type' => 'recapkit_report', 'post_status' => 'draft', 'post_title' => '', 'post_author' => $users['author'] ) );
$made[] = $rid;
update_post_meta( $rid, RecapKit_Reports::META_DEF, wp_slash( array( 'name' => $t['name'], 'cover' => $t['cover'], 'sections' => $t['sections'] ) ) );
$blocks = array();
foreach ( $t['sections'] as $s ) {
	foreach ( $s['blocks'] as $b ) {
		$blocks[ $b['type'] ][] = $b;
	}
}
$check = $blocks['checklist'][0];
$item  = $check['config']['items'][0]['id'];
$item2 = $check['config']['items'][1]['id'];
$post_values = array(
	'd' => array( 'client' => 'Acme <script>x</script>', 'website' => 'javascript:alert(1)', 'date' => '2026-02-30', 'period' => 'Q4' ),
	'v' => array(
		$blocks['text'][0]['id']    => '<p>Hello</p><script>alert(1)</script><a href="javascript:x">l</a>',
		$check['id']                => array( $item => array( 's' => 'done', 'n' => 'fine' ), $item2 => array( 's' => 'hacked', 'n' => '' ) ),
		$blocks['callout'][0]['id'] => "<b>Line</b>\nTwo",
		$blocks['links'][0]['id']   => array( array( 't' => 'x', 'u' => 'data:text/html,hi' ) ),
		'not_a_block'               => 'ignored',
	),
);
$_POST = array( 'recapkit_nonce' => wp_create_nonce( 'recapkit_save_' . $rid ), 'recapkit' => wp_slash( $post_values ) );
RecapKit_Reports::save( $rid, get_post( $rid ) );
$values  = RecapKit_Reports::values( $rid );
$details = RecapKit_Reports::details( $rid );
$ok( 'Acme' === $details['client'] && '' === $details['website'] && '' === $details['date'], 'details cleaned (client, bad URL, impossible date)' );
$ok( false === strpos( $values[ $blocks['text'][0]['id'] ], '<script' ) && false === strpos( $values[ $blocks['text'][0]['id'] ], 'javascript:' ), 'text: script and javascript: link removed' );
$ok( array( $item => array( 's' => 'done', 'n' => 'fine' ) ) === $values[ $check['id'] ], 'checklist: unknown state dropped' );
$ok( "Line\nTwo" === $values[ $blocks['callout'][0]['id'] ], 'highlight: tags stripped, line break kept' );
$ok( ! isset( $values[ $blocks['links'][0]['id'] ] ), 'links: data: URL dropped' );
$ok( ! isset( $values['not_a_block'] ), 'values for unknown blocks ignored' );
$ok( 'Acme – Flow test' === get_the_title( $rid ), 'empty title named after client and template: ' . get_the_title( $rid ) );
$_POST = array( 'recapkit_nonce' => 'bad', 'recapkit' => array( 'd' => array( 'client' => 'Changed' ) ) );
RecapKit_Reports::save( $rid, get_post( $rid ) );
$ok( 'Acme' === RecapKit_Reports::details( $rid )['client'], 'bad nonce: nothing saved' );
$html = RecapKit_PDF::render_html( RecapKit_Render::data( $rid ) );
$ok( false === stripos( $html, '<script' ) && false === stripos( $html, 'javascript:' ), 'report HTML has no script or javascript:' );

echo "code block\n";
$code_block = array( 'id' => 'bcode', 'type' => 'code', 'label' => 'Code', 'help' => '', 'config' => RecapKit_Blocks::sanitize_config( 'code', array( 'placeholder' => '<b>x</b>' ) ) );
$ok( 'x' === $code_block['config']['placeholder'], 'code placeholder: tags stripped' );
$v = RecapKit_Blocks::sanitize_value( $code_block, "<?php\r\n\techo '<script>alert(1)</script>';\0\r\n" );
$ok( "<?php\n\techo '<script>alert(1)</script>';" === $v, 'code kept as typed: CRLF to LF, tab kept, NUL removed, trailing space trimmed' );
$out = RecapKit_Blocks::output( $code_block, $v, array() );
$ok( false === strpos( $out, '<script' ) && false !== strpos( $out, '&lt;script&gt;' ) && false !== strpos( $out, '    echo' ), 'code printed escaped, tab as spaces' );
$ok( '' === RecapKit_Blocks::sanitize_value( $code_block, "  \n\t " ), 'whitespace-only code is empty' );
$ok( 20000 === mb_strlen( RecapKit_Blocks::sanitize_value( $code_block, str_repeat( 'a', 30000 ) ) ), 'code limited to 20,000 characters' );
$ok( '' === RecapKit_Blocks::sanitize_value( $code_block, array( 'not', 'a', 'string' ) ), 'non-string code ignored' );

echo "change maths\n";
$c = RecapKit_Blocks::change( '2.4', '1.2', 'down' );
$ok( 'good' === $c['tone'] && false !== strpos( $c['text'], '50%' ), 'lower is better: ' . $c['text'] );
$c = RecapKit_Blocks::change( '1,000', '1,250', 'up' );
$ok( 'good' === $c['tone'] && false !== strpos( $c['text'], '+250' ), 'thousands separators: ' . $c['text'] );
$c = RecapKit_Blocks::change( '0', '5', 'up' );
$ok( 'good' === $c['tone'] && false === strpos( $c['text'], '%' ), 'from zero: no percentage: ' . $c['text'] );
$c = RecapKit_Blocks::change( 'n/a', '5', 'up' );
$ok( 'flat' === $c['tone'], 'non-numbers: no change shown' );

echo "review\n";
if ( ! $with_users ) {
	echo "  skip review checks (run with: users)\n";
	goto cleanup;
}
update_option( 'recapkit_settings', array_merge( (array) $settings, array( 'review' => true, 'approvers' => array() ) ) );
$ok( RecapKit_Review::is_draft( $rid ), 'review on: report is a draft (watermark)' );
$ok( RecapKit_Render::data( $rid )['draft'], 'render data carries the watermark' );
$review = static function ( $user, $action, $note = '' ) use ( $rid ) {
	wp_set_current_user( $user );
	$_POST = array( 'recapkit_nonce' => wp_create_nonce( 'recapkit_save_' . $rid ), 'recapkit_review' => $action, 'recapkit_review_note' => $note );
	RecapKit_Review::save( $rid );
	return RecapKit_Review::status( $rid );
};
$ok( 'draft' === $review( $users['author'], 'approve' ), 'author can\'t approve' );
$ok( 'submitted' === $review( $users['author'], 'submit' ), 'author submits' );
$ok( 'draft' === $review( $users['editor'], 'changes', 'Fix the summary' ), 'editor requests changes' );
$log = get_post_meta( $rid, RecapKit_Review::LOG, true );
$ok( 'Fix the summary' === end( $log )['note'], 'change request note logged' );
$review( $users['author'], 'submit' );
$ok( 'approved' === $review( $users['editor'], 'approve' ), 'editor approves' );
wp_set_current_user( $users['author'] );
$ok( ! RecapKit_Review::can_edit( $rid ), 'approved report locked for the author' );
$_POST = array( 'recapkit_nonce' => wp_create_nonce( 'recapkit_save_' . $rid ), 'recapkit' => wp_slash( array( 'd' => array( 'client' => 'Tampered' ) ) ) );
RecapKit_Reports::save( $rid, get_post( $rid ) );
$ok( 'Acme' === RecapKit_Reports::details( $rid )['client'], 'locked report: author\'s save ignored' );
$ok( ! RecapKit_Review::is_draft( $rid ), 'approved: no watermark' );
update_option( 'recapkit_settings', array_merge( (array) $settings, array( 'review' => true, 'approvers' => array( $admin ) ) ) );
wp_set_current_user( $users['editor'] );
$ok( ! RecapKit_Review::can_approve(), 'approver list set: editor not on it can\'t approve' );
$ok( 'approved' === $review( $users['editor'], 'reopen' ), 'editor not on the list can\'t reopen' );
$ok( 'draft' === $review( $admin, 'reopen' ), 'admin reopens' );

cleanup:
// Clean up.
$_POST = array();
update_option( 'recapkit_settings', $settings );
foreach ( $made as $id ) {
	wp_delete_post( $id, true );
}
require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ( $with_users ? $users : array() as $u ) {
	if ( $u !== $admin ) {
		wp_delete_user( $u );
	}
}
echo $fail ? "\n$fail FAILED\n" : "\nall passed\n";

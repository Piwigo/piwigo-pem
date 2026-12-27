<?php
include_once(PEM_PATH . 'include/functions_user_local.inc.php');

/**
 * returns the username of an user or a set of users
 */
function get_author_name($ids)
{

  global $conf;
  if (is_string($ids))
  {
    $authors = array($ids);
  }
  else
  {
    $authors = $ids;
  }
  
  $result = array();
  if(!is_null($authors))
  {
    foreach($authors as $author)
    {
      $user_infos_of = get_user_infos_of(array($author));
  
      if (!empty($conf['user_url_template']))
      {
        $author_string = sprintf(
          $conf['user_url_template'],
          $user_infos_of[$author]['id'],
          $user_infos_of[$author]['username']
          );
      }
      else
      {
        $author_string = $user_infos_of[$author]['username'];
      }
      array_push($result, $author_string);
    }
  }

  if (is_string($ids))
  {
    return $result[0];
  }

  return $result;
}

/**
 * returns all infos of a specific user or a set of users
 */
function get_user_infos_of($user_ids)
{
  if (count($user_ids) == 0) {
    return array();
  }
  
  $user_infos_of = get_user_basic_infos_of($user_ids);


  $query = '
SELECT 
    ui.user_id,
    ui.language,
    ui.registration_date,
    ui.pem_remind_every,
    ui.pem_last_reminder,
    u.username as username
  FROM '.USER_INFOS_TABLE.' as ui
  JOIN '.USERS_TABLE.' AS u ON u.id = ui.user_id
  WHERE user_id IN ('.implode(',', $user_ids).')
;';
  $result = pwg_query($query);

  while ($row = pwg_db_fetch_assoc($result))
  {
    $user_infos_of[ $row['user_id'] ] = array_merge(
      $user_infos_of[ $row['user_id'] ],
      $row
    );
  }

  return $user_infos_of;
}

/**
 * checks if the user is translator
 */
function isTranslator($user_id)
{
  global $conf;

  return isset($conf['translator_users'][$user_id]);
}

/**
 * Can this user create an extension?
 *
 * Fake extensions are created by new accounts, only to publish advertising
 * links. Only the members of the group $conf['pem_authors_group_id'] (and the
 * admins) can create an extension. No restriction if it is not configured.
 */
function pem_can_create_extension($user_id)
{
  $group_id = conf_get_param('pem_authors_group_id', null);

  if (is_admin() or empty($group_id))
  {
    return true;
  }

  $query = '
SELECT
    COUNT(*)
  FROM '.USER_GROUP_TABLE.'
  WHERE user_id = '.$user_id.'
    AND group_id = '.intval($group_id).'
;';
  list($is_member) = pwg_db_fetch_row(pwg_query($query));

  return $is_member > 0;
}

/**
 * How many publication requests are waiting for an admin?
 */
function pem_get_nb_pending_requests()
{
  if (empty(conf_get_param('pem_authors_group_id', null)))
  {
    return 0;
  }

  // the JOIN ignores the requests of deleted users
  $query = '
SELECT
    COUNT(*)
  FROM '.PEM_REQUEST_TABLE.' AS r
    JOIN '.USERS_TABLE.' AS u ON u.id = r.idx_user
  WHERE r.state = \'pending\'
;';
  list($nb_requests) = pwg_db_fetch_row(pwg_query($query));

  return (int)$nb_requests;
}

/**
 * Last publication request of a user, null if there is none
 */
function pem_get_last_request($user_id)
{
  $query = '
SELECT *
  FROM '.PEM_REQUEST_TABLE.'
  WHERE idx_user = '.$user_id.'
  ORDER BY id_request DESC
  LIMIT 1
;';
  $requests = query2array($query);

  return $requests[0] ?? null;
}

/**
 * Save the request of a user who wants to create a first extension, and tell
 * the admins on Mattermost. The extension is created only once the request is
 * accepted: a rejected request does not use an extension id.
 *
 * Only 1 pending request per user, and 1 per day.
 *
 * @return array message to display, type of the message
 */
function pem_request_publication()
{
  global $user, $conf;

  if (pem_can_create_extension($user['id']))
  {
    return array(l10n('You can already add an extension.'), 'success');
  }

  // Piwigo has already applied addslashes on $_POST
  $texts = array();
  foreach (array('extension_name' => 255, 'extension_description' => 1000, 'repository_url' => 255) as $field => $max_length)
  {
    $text = (isset($_POST[$field]) and is_string($_POST[$field])) ? trim(stripslashes($_POST[$field])) : '';

    // Piwigo uses utf8mb3: a 4-byte character (emoji) would make the query fail
    $text = trim((string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $text));

    if ('' == $text)
    {
      return array(l10n('Some fields are missing'), 'error');
    }

    $texts[$field] = mb_substr($text, 0, $max_length);
  }

  if (!pem_is_repository_url($texts['repository_url']))
  {
    return array(l10n('Incorrect URL'), 'error');
  }

  if (!isset($_POST['repository_type']) or !in_array($_POST['repository_type'], array('git', 'svn'), true))
  {
    return array(l10n('Some fields are missing'), 'error');
  }

  $query = '
SELECT id_category
  FROM '.PEM_CAT_TABLE.'
;';
  $category_ids = query2array($query, null, 'id_category');

  if (!isset($_POST['extension_category']) or !in_array($_POST['extension_category'], $category_ids, true))
  {
    return array(l10n('Some fields are missing'), 'error');
  }

  $query = '
SELECT
    COUNT(*)
  FROM '.PEM_REQUEST_TABLE.'
  WHERE idx_user = '.$user['id'].'
    AND (state = \'pending\' OR created_on >= NOW() - INTERVAL 1 DAY)
;';
  list($nb_requests) = pwg_db_fetch_row(pwg_query($query));

  if ($nb_requests > 0)
  {
    return array(l10n('You can only send one request per day.'), 'error');
  }

  list($now) = pwg_db_fetch_row(pwg_query('SELECT NOW();'));

  single_insert(
    PEM_REQUEST_TABLE,
    array(
      'idx_user' => $user['id'],
      'extension_name' => pwg_db_real_escape_string($texts['extension_name']),
      'idx_category' => $_POST['extension_category'],
      'description' => pwg_db_real_escape_string($texts['extension_description']),
      // same default language as in extension_mod.inc.php
      'idx_language' => 0 == get_user_lang_id() ? 5 : get_user_lang_id(),
      'repository_type' => $_POST['repository_type'],
      'repository_url' => pwg_db_real_escape_string($texts['repository_url']),
      'created_on' => $now,
    )
  );
  $request_id = pwg_db_insert_id();

  pwg_activity('pem_request', $request_id, 'add', array());

  // displayed in a code block (no mention, no link preview): do not let the user close it
  $texts = str_replace('`', "'", $texts);

  notify_mattermost(implode("\n", array(
    '['.$conf['mattermost_notif_type'].'] user #'.$user['id'].' ('.$user['username'].') asks to create a first extension, IP='.$_SERVER['REMOTE_ADDR'],
    '```',
    $texts['extension_name'],
    $texts['repository_url'],
    '',
    $texts['extension_description'],
    '```',
    'Accept or reject: '.get_absolute_root_url().'admin.php?page=plugin-piwigo_pem-pending',
  )));

  return array(l10n('Your request has been sent. You will receive an email once your extension is created.'), 'success');
}

/**
 * Name of the group defined in $conf['pem_authors_group_id'], null if there is
 * no such group
 */
function pem_get_authors_group_name()
{
  $query = '
SELECT
    name
  FROM `'.GROUPS_TABLE.'`
  WHERE id = '.intval(conf_get_param('pem_authors_group_id', 0)).'
;';
  $groups = query2array($query, null, 'name');

  return $groups[0] ?? null;
}

/**
 * Create the extension described in a publication request
 *
 * @param array $request row of PEM_REQUEST_TABLE
 * @return int id of the extension
 */
function pem_create_requested_extension($request)
{
  // same rules as in extension_svn.inc.php
  $root_dir = pem_safe_filename(preg_replace('/\.git$/', '', basename(rtrim($request['repository_url'], '/'))));

  single_insert(
    PEM_EXT_TABLE,
    array(
      'idx_user' => $request['idx_user'],
      'name' => pwg_db_real_escape_string($request['extension_name']),
      'description' => pwg_db_real_escape_string($request['description']),
      'idx_language' => $request['idx_language'],
      $request['repository_type'].'_url' => pwg_db_real_escape_string($request['repository_url']),
      'archive_root_dir' => pwg_db_real_escape_string($root_dir),
      'archive_name' => pwg_db_real_escape_string($root_dir.'_%.zip'),
    )
  );
  $extension_id = pwg_db_insert_id();

  single_insert(
    PEM_EXT_CAT_TABLE,
    array(
      'idx_category' => $request['idx_category'],
      'idx_extension' => $extension_id,
    )
  );

  pwg_activity('pem_extension', $extension_id, 'add', array('request' => $request['id_request']));

  return $extension_id;
}

/**
 * Accept or reject a publication request. If accepted, the extension is created
 * and its author becomes a member of $conf['pem_authors_group_id'].
 *
 * @param int $request_id
 * @param string $state accepted or rejected
 * @param string $reason of the rejection. The user is notified only if there is one
 * @return array|false false if the request is already processed. The key
 *   "notified" tells if the email has been sent.
 */
function pem_process_request($request_id, $state, $reason='')
{
  global $user, $conf;

  $query = '
SELECT
    r.*,
    u.username,
    u.mail_address,
    ui.language
  FROM '.PEM_REQUEST_TABLE.' AS r
    JOIN '.USERS_TABLE.' AS u ON u.id = r.idx_user
    JOIN '.USER_INFOS_TABLE.' AS ui ON ui.user_id = u.id
  WHERE r.id_request = '.$request_id.'
;';
  $requests = query2array($query);

  if (0 == count($requests))
  {
    return false;
  }

  $request = $requests[0];

  // The state is changed first, and checked in the same query: if 2 admins
  // accept the request at the same time, only 1 extension is created. A
  // rejected request can still be accepted.
  $query = '
UPDATE '.PEM_REQUEST_TABLE.'
  SET state = \''.$state.'\',
      processed_on = NOW(),
      processed_by = '.$user['id'].',
      reason = '.('' == $reason ? 'NULL' : '\''.pwg_db_real_escape_string($reason).'\'').'
  WHERE id_request = '.$request_id.'
    AND state IN ('.('accepted' == $state ? '\'pending\', \'rejected\'' : '\'pending\'').')
;';
  pwg_query($query);

  if (0 == pwg_db_changes())
  {
    return false;
  }

  pwg_activity('pem_request', $request_id, 'edit', array('state' => $state));

  $output = array(
    'username' => $request['username'],
    'extension_name' => $request['extension_name'],
    'extension_id' => null,
    'notified' => false,
  );

  $message = '['.$conf['mattermost_notif_type'].'] user #'.$user['id'].' ('.$user['username'].') '.$state.' the publication request of user #'.$request['idx_user'].' ('.$request['username'].')';

  if ('accepted' == $state)
  {
    $output['extension_id'] = pem_create_requested_extension($request);

    single_update(
      PEM_REQUEST_TABLE,
      array('idx_extension' => $output['extension_id']),
      array('id_request' => $request_id)
    );

    single_insert(
      USER_GROUP_TABLE,
      array(
        'user_id' => $request['idx_user'],
        'group_id' => intval($conf['pem_authors_group_id']),
      ),
      array('ignore' => true)
    );

    $message.= ', extension #'.$output['extension_id'].' created';
  }

  notify_mattermost($message);

  if (empty($request['mail_address']) or ('rejected' == $state and '' == $reason))
  {
    return $output;
  }

  include_once(PHPWG_ROOT_PATH.'include/functions_mail.inc.php');

  // the email is in the language of the user, not in the language of the admin
  switch_lang_to($request['language']);

  $content = l10n('Hello %s,', $request['username'])."\n\n";

  if ('accepted' == $state)
  {
    $subject = l10n('Your extension has been created');
    $content.= l10n('Your request has been accepted and your extension "%s" has been created. You can now complete its page and publish its first revision:', $request['extension_name'])."\n";
    $content.= get_absolute_root_url().'index.php?eid='.$output['extension_id'];
  }
  else
  {
    $subject = l10n('Your publication request');
    $content.= l10n('Your request about "%s" has not been accepted:', $request['extension_name'])."\n\n";
    $content.= $reason;
  }

  $output['notified'] = (bool)pwg_mail(
    $request['mail_address'],
    array(
      'subject' => $subject,
      'content' => $content,
      'content_format' => 'text/plain',
    )
  );

  switch_lang_back();

  return $output;
}

/**
 * Limit user action
 * Checks how many extension in 24H a user has created
 * Checks how many revisions a user has deleted in 24H
 * 
 * This function is implemented to limit hacker actions, they try all different form to fin weaknesses
 * If a user adds more than on extenion and deletes more than 3 revisions per 24H the activity is suspicious
 */

function check_user_activity()
{

  global $user, $logger, $conf;
  //Get current user activity related creating extensions
  $query ='
SELECT 
    count(*)
  FROM '.ACTIVITY_TABLE.'
  WHERE object = "pem_extension" 
    AND action = "add"
    AND performed_by = '.$user['id'].'
    AND occured_on >= NOW() - INTERVAL 1 DAY;
;';

  list($nb_add_ext) = pwg_db_fetch_row(pwg_query($query));

  //Get current user activity related to deleting revisions
  $query ='
SELECT 
    count(*)
  FROM '.ACTIVITY_TABLE.'
  WHERE object = "pem_revision" 
    AND action = "delete"
    AND performed_by = '.$user['id'].'
    AND occured_on >= NOW() - INTERVAL 1 DAY;
;';

  list($nb_del_rev) = pwg_db_fetch_row(pwg_query($query));

  if (!is_admin() and (1 < $nb_add_ext or 3 < $nb_del_rev))
  {
    $logger->info('Suspicious activity in FILE = '.__FILE__.', LINE = '.__LINE__);

    // $country_code = geoip_country_code_by_name($_SERVER['REMOTE_ADDR']);
    // $country_name = geoip_country_name_by_name($_SERVER['REMOTE_ADDR']);

    $country_code = 'unkown';
    $country_name = 'unkown';

    notify_mattermost('['.$conf['mattermost_notif_type'].'] user #'.$user['id'].' ('.$user['username'].') has suspicious PEM activity, IP='.$_SERVER['REMOTE_ADDR'].' country='.$country_code.'/'.$country_name);
    $message = l10n('This action cannot be performed at this time. Please contact an admin.');
    
    exit($message);
  }
}
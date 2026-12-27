<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

include_once(PHPWG_ROOT_PATH.'admin/include/functions.php');
include_once(PHPWG_ROOT_PATH.'admin/include/tabsheet.class.php');

check_status(ACCESS_ADMINISTRATOR);

global $template, $page;

load_language('common.lang', PEM_PATH);

$pem_admin_url = get_root_url().'admin.php?page=plugin-piwigo_pem';

$page['tab'] = (isset($_GET['tab']) and 'processed' == $_GET['tab']) ? 'processed' : 'pending';

// +-----------------------------------------------------------------------+
// | Configuration                                                         |
// +-----------------------------------------------------------------------+

$group_name = pem_get_authors_group_name();

if (is_null($group_name))
{
  $page['errors'][] = l10n('The group defined in %s does not exist.', '$conf[\'pem_authors_group_id\']');
}

// +-----------------------------------------------------------------------+
// | Tabs                                                                  |
// +-----------------------------------------------------------------------+

$nb_pending = pem_get_nb_pending_requests();

$tabsheet = new tabsheet();
$tabsheet->set_id('piwigo_pem');
$tabsheet->add('pending', '<span class="icon-hourglass"></span>'.l10n('Pending requests').($nb_pending > 0 ? ' (<span id="pemNbPending">'.$nb_pending.'</span>)' : ''), $pem_admin_url.'-pending');
$tabsheet->add('processed', '<span class="icon-ok"></span>'.l10n('Processed requests'), $pem_admin_url.'-processed');
$tabsheet->select($page['tab']);
$tabsheet->assign();

// +-----------------------------------------------------------------------+
// | List of requests                                                      |
// +-----------------------------------------------------------------------+

$requests = array();

if (!is_null($group_name))
{
  $query = '
SELECT
    r.*,
    u.username,
    u.mail_address,
    ui.registration_date,
    admins.username AS admin_name,
    c.name AS category_name,
    e.id_extension
  FROM '.PEM_REQUEST_TABLE.' AS r
    JOIN '.USERS_TABLE.' AS u ON u.id = r.idx_user
    JOIN '.USER_INFOS_TABLE.' AS ui ON ui.user_id = u.id
    LEFT JOIN '.USERS_TABLE.' AS admins ON admins.id = r.processed_by
    LEFT JOIN '.PEM_CAT_TABLE.' AS c ON c.id_category = r.idx_category
    LEFT JOIN '.PEM_EXT_TABLE.' AS e ON e.id_extension = r.idx_extension
  WHERE r.state '.('pending' == $page['tab'] ? '=' : '!=').' \'pending\'
  ORDER BY '.('pending' == $page['tab'] ? 'r.created_on ASC' : 'r.processed_on DESC').'
  LIMIT 100
;';
  $result = pwg_query($query);

  while ($row = pwg_db_fetch_assoc($result))
  {
    $requests[] = array(
      'ID' => $row['id_request'],
      'USER_ID' => $row['idx_user'],
      'USERNAME' => $row['username'],
      'EMAIL' => $row['mail_address'],
      'REGISTERED_ON' => format_date($row['registration_date'], array('day', 'month', 'year')),
      'EXTENSION_NAME' => $row['extension_name'],
      'CATEGORY' => empty($row['category_name']) ? '' : l10n($row['category_name']),
      'DESCRIPTION' => $row['description'],
      'REPOSITORY_URL' => $row['repository_url'],
      // empty if the extension has been deleted since
      'U_EXTENSION' => empty($row['id_extension']) ? '' : get_root_url().'index.php?eid='.$row['id_extension'],
      'EXTENSION_ID' => $row['id_extension'],
      'CREATED_ON' => format_date($row['created_on'], array('day', 'month', 'year', 'time')),
      'STATE' => $row['state'],
      'REASON' => (string)$row['reason'],
      'PROCESSED_ON' => empty($row['processed_on']) ? '' : format_date($row['processed_on'], array('day', 'month', 'year', 'time')),
      'PROCESSED_BY' => $row['admin_name'],
      'U_PROFILE' => get_root_url().'index.php?uid='.$row['idx_user'],
    );
  }
}

$template->set_filename('pem_admin_content', realpath(PEM_PATH.'template/admin_requests.tpl'));

$template->assign(
  array(
    'ADMIN_PAGE_TITLE' => 'PEM',
    'TAB' => $page['tab'],
    'REQUESTS' => $requests,
    'GROUP_NAME' => $group_name,
    'PWG_TOKEN' => get_pwg_token(),
  )
);

$template->assign_var_from_handle('ADMIN_CONTENT', 'pem_admin_content');

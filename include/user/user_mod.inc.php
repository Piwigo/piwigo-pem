<?php
// +-----------------------------------------------------------------------+
// |                           Initialization                              |
// +-----------------------------------------------------------------------+

global $user, $logger;

$current_user_page_id = $_GET['uid'];

// +-----------------------------------------------------------------------+
// |                           Form submission                             |
// +-----------------------------------------------------------------------+

if (isset($_POST['pem_action']) and isset($_POST['submit']) and "edit_user_info" == $_POST['pem_action'])
{

  check_status(ACCESS_CLASSIC);

  // any string: the content is checked by check_and_save_user_infos
  check_input_parameter('user_name', $_POST, false, '/^/');
  check_input_parameter('user_email', $_POST, false, '/^/');
  
  if (isset($user['id']) and $user['id'] == $current_user_page_id)
  {
    // check_and_save_user_infos uses the error codes of the web service
    include_once(PHPWG_ROOT_PATH.'include/ws_core.inc.php');

    // same function as pwg.users.setInfo: it checks the values and saves them
    $updated_user = check_and_save_user_infos(
      array(
        // never trust the user_id of the form: a user can only edit their own account
        'user_id'  => array($user['id']),
        'username' => $_POST['user_name'] ?? '',
        'email'    => $_POST['user_email'] ?? '',
      )
    );

    if (isset($updated_user['error']))
    {
      $template->assign(
        array(
          'MESSAGE' => $updated_user['error']['message'],
          'MESSAGE_TYPE' => 'error'
        )
      );
      $page['errors'][] = $updated_user['error']['message'];
    }
    else
    {
      // $country_code = geoip_country_code_by_name($_SERVER['REMOTE_ADDR']);
      // $country_name = geoip_country_name_by_name($_SERVER['REMOTE_ADDR']);

      $country_code = 'unkown';
      $country_name = 'unkown';

      notify_mattermost('['.$conf['mattermost_notif_type'].'] user #'.$user['id'].' ('.$user['username'].') updated their information , IP='.$_SERVER['REMOTE_ADDR'].' country='.$country_code.'/'.$country_name);
      pwg_activity('pem_user', $user['id'], 'edit', array());

      $template->assign(
        array(
          'MESSAGE' => l10n('User succesfully updated.'),
          'MESSAGE_TYPE' => 'success'
        )
      );
    }
  }
  else
  {
    $template->assign(
      array(
        'MESSAGE' => l10n('You must the current user to modify the information.'),
        'MESSAGE_TYPE' => 'error'
      )
    );

    $logger->info('not author on '.$_POST['pem_action'].' in FILE = '.__FILE__.', LINE = '.__LINE__);
    set_status_header(489);
    return;
  }
}

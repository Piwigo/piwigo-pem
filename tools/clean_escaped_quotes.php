<?php
// +-----------------------------------------------------------------------+
// | PEM - a PHP based Extension Manager                                   |
// | Copyright (C) 2005-2016 PEM Team - http://piwigo.org                  |
// +-----------------------------------------------------------------------+
// | This program is free software; you can redistribute it and/or modify  |
// | it under the terms of the GNU General Public License as published by  |
// | the Free Software Foundation                                          |
// |                                                                       |
// | This program is distributed in the hope that it will be useful, but   |
// | WITHOUT ANY WARRANTY; without even the implied warranty of            |
// | MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU      |
// | General Public License for more details.                              |
// |                                                                       |
// | You should have received a copy of the GNU General Public License     |
// | along with this program; if not, write to the Free Software           |
// | Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA 02111-1307, |
// | USA.                                                                  |
// +-----------------------------------------------------------------------+

// Texts used to be escaped twice before being saved: the database contains
// "l\'extension" instead of "l'extension". This script removes the additional
// backslashes. It must be executed once, just after the update of the plugin.
//
// Usage, from the "tools" directory:
//   php clean_escaped_quotes.php --dry-run
//   php clean_escaped_quotes.php

if (php_sapi_name() != 'cli')
{
  die('this script must be run from cli');
}

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
define('PHPWG_ROOT_PATH', '../../../');
include(PHPWG_ROOT_PATH.'include/common.inc.php');

$opt = getopt('', array('dry-run'));
$dry_run = isset($opt['dry-run']);

/**
 * Removes the additional backslashes of a text, only when the whole text was
 * escaped. Several passes are possible: some texts were escaped more than twice.
 *
 * If a single quote or backslash is not escaped, the text was saved as typed by
 * the author and its backslashes are legitimate, like in "C:\Program Files\".
 */
function pem_unescape_text($text)
{
  while (preg_match('/\\\\[\'"]/', $text) and addslashes(stripslashes($text)) === $text)
  {
    $text = stripslashes($text);
  }

  return $text;
}

/**
 * Displays only the parts of a text around the backslashes, on one line.
 */
function pem_text_extract($text, $pattern)
{
  $text = preg_replace('/\s+/', ' ', mb_scrub($text, 'UTF-8'));
  preg_match_all('/.{0,25}'.$pattern.'.{0,25}/u', $text, $matches);

  return implode(' [...] ', $matches[0]);
}

$fields = array(
  array('table' => PEM_EXT_TABLE,       'keys' => array('id_extension'),                  'field' => 'name'),
  array('table' => PEM_EXT_TABLE,       'keys' => array('id_extension'),                  'field' => 'description'),
  array('table' => PEM_EXT_TRANS_TABLE, 'keys' => array('idx_extension', 'idx_language'), 'field' => 'description'),
  array('table' => PEM_REV_TABLE,       'keys' => array('id_revision'),                   'field' => 'description'),
  array('table' => PEM_REV_TRANS_TABLE, 'keys' => array('idx_revision', 'idx_language'),  'field' => 'description'),
  array('table' => PEM_LINKS_TABLE,     'keys' => array('id_link'),                       'field' => 'name'),
);

$total = array('cleaned' => 0, 'not modified' => 0);

foreach ($fields as $field)
{
  $query = '
SELECT
    '.implode(', ', $field['keys']).',
    '.$field['field'].' AS content
  FROM '.$field['table'].'
  WHERE INSTR('.$field['field'].', CHAR(92)) > 0
  ORDER BY '.implode(', ', $field['keys']).'
;';
  $rows = query2array($query);

  foreach ($rows as $row)
  {
    $where = array();
    foreach ($field['keys'] as $key)
    {
      $where[] = $key.' = '.(int)$row[$key];
    }
    $where = implode(' AND ', $where);

    $label = $field['table'].'.'.$field['field'].', '.$where;

    $new_content = pem_unescape_text($row['content']);

    if ($new_content === $row['content'])
    {
      $total['not modified']++;
      echo '[not modified] '.$label."\n";
      echo '    '.pem_text_extract($row['content'], '\\\\')."\n";
      continue;
    }

    // same rule as in the forms: no double quote and no HTML in a name
    if ('name' == $field['field'])
    {
      $new_content = pem_clean_name($new_content);
    }

    $total['cleaned']++;
    echo '[cleaned] '.$label."\n";
    echo '  - '.pem_text_extract($row['content'], '\\\\')."\n";
    echo '  + '.pem_text_extract($new_content, '[\'"\\\\]')."\n";

    if (!$dry_run)
    {
      $query = '
UPDATE '.$field['table'].'
  SET '.$field['field'].' = \''.pwg_db_real_escape_string($new_content).'\'
  WHERE '.$where.'
;';
      pwg_query($query);
    }
  }
}

echo "\n";
echo 'texts cleaned: '.$total['cleaned']."\n";
echo 'texts with legitimate backslashes, not modified: '.$total['not modified']."\n";
echo $dry_run ? "dry run, the database was not modified\n" : "database updated\n";

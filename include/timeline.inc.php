<?php
/**
 * Timeline of the latest releases, all categories together but the languages:
 * they are released at the same time as Piwigo.
 *
 * One line for each extension and each day, even with several revisions.
 *
 * index.php?timeline
 * index.php?timeline&type=12 only the plugins
 * index.php?timeline&before=20261217 older releases
 */

// the page contains at least this number of revisions: days are never cut
$nb_revisions_per_page = conf_get_param('pem_timeline_nb_revisions', 60);

check_input_parameter('type', $_GET, false, '/^\d+$/');
check_input_parameter('before', $_GET, false, '/^\d{8}$/');

$language_category_id = 8;

$query = '
SELECT
    id_category,
    name
  FROM '.PEM_CAT_TABLE.'
  WHERE id_category != '.$language_category_id.'
  ORDER BY id_category DESC
;';
$timeline_categories = query2array($query, 'id_category', 'name');

$category_ids = array_keys($timeline_categories);
if (isset($_GET['type']) and isset($timeline_categories[$_GET['type']]))
{
  $category_ids = array($_GET['type']);
}

$pem_root_url = get_absolute_root_url();
$base_url = $pem_root_url.'index.php?timeline';
$filter_url = $base_url.(1 == count($category_ids) ? '&type='.$category_ids[0] : '');

// +-----------------------------------------------------------------------+
// |                        Revisions of the page                          |
// +-----------------------------------------------------------------------+

$from_tables = '
  FROM '.PEM_REV_TABLE.' AS r
    INNER JOIN '.PEM_EXT_TABLE.' AS e ON e.id_extension = r.idx_extension
    INNER JOIN '.PEM_EXT_CAT_TABLE.' AS ec ON ec.idx_extension = r.idx_extension
  WHERE ec.idx_category IN ('.implode(',', $category_ids).')';

if (isset($_GET['before']))
{
  $from_tables.= '
    AND r.date < '.(int)strtotime($_GET['before']);
}

// the page stops at the beginning of the day of the last revision
$query = '
SELECT
    r.date'.$from_tables.'
  ORDER BY r.date DESC
  LIMIT 1 OFFSET '.((int)$nb_revisions_per_page - 1).'
;';
$limit_dates = query2array($query, null, 'date');

$first_day = null;
if (count($limit_dates) > 0)
{
  $first_day = strtotime(date('Ymd', $limit_dates[0]));
}

$query = '
SELECT
    r.id_revision,
    r.date,
    r.version,
    r.author,
    r.idx_extension,
    e.name,
    ec.idx_category'.$from_tables;
if (isset($first_day))
{
  $query.= '
    AND r.date >= '.$first_day;
}
$query.= '
  ORDER BY r.date DESC, r.id_revision DESC
;';
// an extension may have several categories: only one line for each revision
$revisions = query2array($query, 'id_revision');

// +-----------------------------------------------------------------------+
// |                       One line for each extension                     |
// +-----------------------------------------------------------------------+

$releases = array();
foreach ($revisions as $revision)
{
  $release_key = date('Ymd', $revision['date']).'-'.$revision['idx_extension'];

  if (!isset($releases[$release_key]))
  {
    // the first one is the most recent of the day
    $releases[$release_key] = $revision;
    $releases[$release_key]['versions'] = array();
  }
  $releases[$release_key]['versions'][] = $revision['version'];
}

$days = array();
if (count($releases) > 0)
{
  $revision_ids = array_column($releases, 'id_revision');
  $revision_infos_of = get_revision_infos_of($revision_ids);
  $versions_of = get_versions_of_revision($revision_ids);

  $query = '
SELECT
    idx_extension,
    MIN(date) AS first_date
  FROM '.PEM_REV_TABLE.'
  WHERE idx_extension IN ('.implode(',', array_unique(array_column($releases, 'idx_extension'))).')
  GROUP BY idx_extension
;';
  $first_date_of = query2array($query, 'idx_extension', 'first_date');

  // the author of the revision, not the ones of the extension
  $username_of = array();
  $author_ids = array_unique(array_filter(array_column($releases, 'author')));
  if (count($author_ids) > 0)
  {
    $query = '
SELECT
    '.$conf['user_fields']['id'].' AS id,
    '.$conf['user_fields']['username'].' AS username
  FROM '.USERS_TABLE.'
  WHERE '.$conf['user_fields']['id'].' IN ('.implode(',', $author_ids).')
;';
    $username_of = query2array($query, 'id', 'username');
  }

  $category_icons = conf_get_param('categories_icon', array());

  foreach ($releases as $release)
  {
    $day = date('Ymd', $release['date']);

    if (!isset($days[$day]))
    {
      $date = date('Y-m-d', $release['date']);

      $date_format = array('day', 'month');
      if ($release['date'] < strtotime('-300 days'))
      {
        $date_format[] = 'year';
      }

      $days[$day] = array(
        'is_today' => date('Ymd') == $day,
        'day_name' => format_date($date, array('day_name')),
        'date' => format_date($date, $date_format),
        'releases' => array(),
      );
    }

    // from the oldest to the newest
    $compatible_versions = array_reverse($versions_of[$release['id_revision']]);

    $days[$day]['releases'][] = array(
      'name' => pem_clean_name($release['name']),
      'url' => $pem_root_url.'index.php?eid='.$release['idx_extension'].'&rid='.$release['id_revision'],
      'version' => pem_clean_name($release['version']),
      'nb_revisions' => count($release['versions']),
      'all_versions' => pem_clean_name(implode(', ', array_reverse($release['versions']))),
      'summary' => pem_get_summary($revision_infos_of[$release['id_revision']]['description']),
      'is_new' => date('Ymd', $first_date_of[$release['idx_extension']]) == $day,
      'compatibility' => count($compatible_versions) > 2 ? $compatible_versions[0].' - '.end($compatible_versions) : implode(', ', $compatible_versions),
      'category_id' => $release['idx_category'],
      'category' => $timeline_categories[$release['idx_category']],
      'icon_class' => isset($category_icons[$release['idx_category']]) ? $category_icons[$release['idx_category']] : '',
      'author_id' => $release['author'],
      'author' => isset($username_of[$release['author']]) ? pem_clean_name($username_of[$release['author']]) : '',
    );
  }
}

// +-----------------------------------------------------------------------+
// |                                Filters                                |
// +-----------------------------------------------------------------------+

$filters = array(
  array(
    'label' => l10n('All'),
    'url' => $base_url,
    'is_active' => 1 != count($category_ids),
  ),
);
foreach ($timeline_categories as $category_id => $category_name)
{
  $filters[] = array(
    'label' => l10n($category_name.'s'),
    'url' => $base_url.'&type='.$category_id,
    'is_active' => array($category_id) == $category_ids,
  );
}

$older_url = null;
if (isset($first_day))
{
  $query = '
SELECT
    COUNT(*)'.$from_tables.'
    AND r.date < '.$first_day.'
;';
  list($nb_older) = pwg_db_fetch_row(pwg_query($query));

  if ($nb_older > 0)
  {
    $older_url = $filter_url.'&before='.date('Ymd', $first_day);
  }
}

$template->set_filenames(array('pem_page' => realpath(PEM_PATH.'template/timeline.tpl')));
$template->assign(
  array(
    'TIMELINE_CSS_DATE' => date('YmdHis', filemtime(PEM_PATH.'styles/css/timeline.css')),
    'timeline_filters' => $filters,
    'timeline_days' => $days,
    'U_OLDER' => $older_url,
    'U_LATEST' => isset($_GET['before']) ? $filter_url : null,
  )
);

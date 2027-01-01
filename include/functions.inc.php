<?php

/**
 * removes HTML from a description written by an author, before sending it to
 * another application: Piwigo does not always escape what it receives. On the
 * pages of PEM, escape the description instead: it may contain "<slug>"
 */
function pem_clean_description($text)
{
  // whatever remains after strip_tags must not look like a tag
  return preg_replace('#<(?=[a-z/!?])#i', '< ', strip_tags((string)$text));
}

/**
 * removes HTML from a short text written by an author: name, version... Unlike
 * descriptions, they are used in HTML attributes: no double quote, no entity.
 */
function pem_clean_name($text)
{
  $text = (string)$text;

  do
  {
    $previous = $text;
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  }
  while ($text !== $previous);

  return trim(str_replace('"', "'", pem_clean_description($text)));
}

/**
 * returns the first useful line of a description, to display it on a single line.
 * It is not HTML: it must be escaped in the template.
 */
function pem_get_summary($text)
{
  $summary = '';

  foreach (explode("\n", (string)$text) as $line)
  {
    // without the bullet of a list or the mark of a title, but keep "#123"
    $line = trim(preg_replace('/^(?:[\s*>-]|•|#+\s)+/', '', $line));

    if ('' === $line)
    {
      continue;
    }

    $summary = $line;

    // a line like "Changes:" only introduces the next one
    if (':' != substr($line, -1))
    {
      break;
    }
  }

  return $summary;
}

/**
 * cleans the texts of the submitted form, before saving them
 */
function pem_clean_post()
{
  // Piwigo has already applied addslashes on $_POST: never call
  // pwg_db_real_escape_string on these texts, they would be escaped twice
  foreach (array('extension_name', 'link_name', 'revision_version') as $field)
  {
    if (isset($_POST[$field]) and is_string($_POST[$field]))
    {
      $_POST[$field] = addslashes(pem_clean_name(stripslashes($_POST[$field])));
    }
  }

  // descriptions are saved as written by the author: they are escaped when
  // displayed and cleaned when sent by the API
}

/**
 * is it a valid URL for a SVN/Git repository? This URL is used in shell commands
 */
function pem_is_repository_url($url)
{
  return 1 === preg_match('#^(https?|svn|git)://[\w.~%/:@+,=-]+$#D', $url);
}

/**
 * returns a filename safe to be stored on disk and used in shell commands
 */
function pem_safe_filename($filename)
{
  return ltrim(preg_replace('/[^\w.+-]/', '_', basename($filename)), '.-');
}

/**
 * deletes a temporary directory of PEM at the end of the request, even after an
 * error.
 *
 * Only accepts a directory with a random name (md5 or uniqid), directly in
 * "git_clone", "svn_import" or "zip_create". Anything else is ignored.
 */
function pem_delete_at_shutdown($path)
{
  if (!preg_match('#/(git_clone|svn_import|zip_create)/([0-9a-f]{32}|[0-9a-f]{13})$#D', $path))
  {
    return;
  }

  // the current directory may change before the end of the request
  $parent = realpath(dirname($path));
  if (false === $parent)
  {
    return;
  }

  register_shutdown_function('pem_delete_dir', $parent.'/'.basename($path));
}

/**
 * deletes a directory and its content. Symbolic links are deleted, never followed.
 */
function pem_delete_dir($path)
{
  if (is_link($path) or !is_dir($path))
  {
    return;
  }

  $iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST,
    RecursiveIteratorIterator::CATCH_GET_CHILD
  );

  foreach ($iterator as $file)
  {
    if ($file->isDir() and !$file->isLink())
    {
      @rmdir($file->getPathname());
    }
    else
    {
      @unlink($file->getPathname());
    }
  }

  @rmdir($path);
}

/**
 * removes the unsafe symbolic links of a repository. "zip" follows links: a link
 * to a file outside of the repository would publish a file of the server.
 *
 * Links to a file or a directory of the repository are kept, "zip" replaces them
 * by a copy. Links to a directory containing other links are removed, to avoid
 * infinite loops.
 */
function pem_remove_unsafe_symlinks($path)
{
  $root = realpath($path);

  $links = array();
  $iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
  );
  foreach ($iterator as $file)
  {
    if ($file->isLink())
    {
      $links[] = $file->getPathname();
    }
  }

  foreach ($links as $link)
  {
    $target = realpath($link);

    $is_safe = (false !== $target and 0 === strpos($target, $root.'/'));
    if ($is_safe and is_dir($target))
    {
      foreach ($links as $other_link)
      {
        if (0 === strpos($other_link, $target.'/'))
        {
          $is_safe = false;
          break;
        }
      }
    }

    if (!$is_safe)
    {
      unlink($link);
    }
  }
}

/**
 * sort an array by version number
 */
function versort($array)
{
  if (empty($array)) return array();
  
  if (is_array($array[0])) {
    usort($array, 'pem_version_compare');
  }
  else {
    usort($array, 'version_compare');
  }

  return $array;
}

/**
 * specific version_compare for PEM
 */
function pem_version_compare($a, $b)
{
  return version_compare($a['version'], $b['version']);
}


/**
 * extracts a subfield from nested array
 */
function array_from_subfield($hash, $field)
{
  $array = array();
  
  foreach ($hash as $row)
  {
    array_push($array, $row[$field]);
  }

  return $array;
}


/**
 * generate read-only rating stars as displayed by jQuery Raty
 */
function generate_static_stars($score, $space=true)
{
  if ($score === null) return null;
  
  $score = min(max($score, 0), 5);
  $floor = floor($score);
  $space = $space ? "\n" : null;
  
  $html = null;
  for ($i=1; $i<=$floor; $i++)
  {
    $html.= '<i alt="'.$i.'" class="icon-star"></i>'.$space;
  }
  
  if ($score != 5)
  {
    if ($score-$floor <= .25)
    {
      $html.= '<i alt="'.($floor+1).'" class="icon-star"></i>'.$space;
    }
    else if ($score-$floor <= .75)
    {
      $html.= '<i alt="'.($floor+1).'" class="icon-star-half"></i>'.$space;
    }
    else
    {
      $html.= '<i alt="'.($floor+1).'" class="icon-star-empty"></i>'.$space;
    }
  
    for ($i=$floor+2; $i<=5; $i++)
    {
      $html.= '<i alt="'.$i.'" class="icon-star-empty"></i>'.$space;
    }
  }
  
  return $html;
}

/**
 * create necessary vars for the navigation bar
 */
function create_pagination_bar($base_url, $nb_pages, $current_page, $param_name)
{
  global $conf;

  $navbar = array();
  $pages_around = $conf['paginate_pages_around'];
  $url = $base_url.(preg_match('/\?/', $base_url) ? '&' : '?').$param_name.'=';

  // current page detection
  if (!isset($current_page) or !is_numeric($current_page) or $current_page < 0)
  {
    $current_page = 1;
  }

  // navigation bar useful only if more than one page to display !
  if ($nb_pages > 1)
  {
    $navbar['CURRENT_PAGE'] = $current_page;

    // link to first and previous page?
    if ($current_page > 1)
    {
      $navbar['URL_FIRST'] = $url . 1;
      $navbar['URL_PREV'] = $url . ($current_page - 1);
    }
    // link on next page?
    if ($current_page < $nb_pages)
    {
      $navbar['URL_NEXT'] = $url . ($current_page + 1);
      $navbar['URL_LAST'] = $url . $nb_pages;
    }

    // pages to display
    $navbar['pages'] = array();
    $navbar['pages'][1] = $url;
    $navbar['pages'][$nb_pages] = $url.$nb_pages;

    for ($i = max($current_page - $pages_around, 2), $stop = min($current_page + $pages_around + 1, $nb_pages);
         $i < $stop; $i++)
    {
      $navbar['pages'][$i] = $url.$i;
    }
    ksort($navbar['pages']);
  }
  return $navbar;
}

/**
 * Returns the number of pages to display in a pagination bar, given the number
 * of items and the number of items per page.
 */
function get_nb_pages($nb_items, $nb_items_per_page)
{
  return intval(($nb_items - 1) / $nb_items_per_page) + 1;
}

/***
 * Notify mattermost
 */
function notify_mattermost($message)
{
  global $conf;

  if (!isset($conf['mattermost_webhook_url']))
  {
    return 'ko';
  }

  $mattermost_data = array(
    'text' => $message,
    'channel' => $conf['mattermost_channel'],
  );

  // the message may contain "&", "+" or "%": without urlencode, it would be truncated
  $payload = 'payload='.urlencode(json_encode($mattermost_data, JSON_INVALID_UTF8_SUBSTITUTE));

  $ch = curl_init($conf['mattermost_webhook_url']);
  curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
  curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

  $result = curl_exec($ch);

  return $result;
}


/**
 * Check how many downloads and since how long a revision was added
 * if the user isn't an admin and the revision was published more than 1 hour ago or has more than 10 downlaods
 * Then it can't be deleted
 */

function can_revision_be_deleted($id_revision)
{
    $query = '
SELECT
    id_revision,
    nb_downloads,
    date
  FROM '.PEM_REV_TABLE.'
  WHERE id_revision = '.$id_revision.'
;';

  $result = query2array($query, null);
  $nb_downloads = $result[0]['nb_downloads'];
  $date_created = strtotime($result[0]['date']);
  $one_hour_ago = time() - 3600;

  //By default lets set this to false
  $can_delete_revision = false;

  if (is_admin())
  {
    $can_delete_revision = true;
  } elseif ($date_created > $one_hour_ago and 10 > $nb_downloads)
  {
    $can_delete_revision = true;
  }

  return $can_delete_revision;
}
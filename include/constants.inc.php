<?php

global $prefixeTable;
define('DEFAULT_PREFIX_TABLE', 'piwigo_');

if (!isset($prefixeTable))
{
  $prefixeTable = DEFAULT_PREFIX_TABLE;
}

define( 'PEM_EXT_TABLE',        $prefixeTable.'pem_'.'extensions' );
define( 'PEM_CAT_TABLE' ,       $prefixeTable.'pem_'.'categories' );
define( 'PEM_VER_TABLE',        $prefixeTable.'pem_'.'versions' );
define( 'PEM_REV_TABLE',        $prefixeTable.'pem_'.'revisions' );
define( 'PEM_COMP_TABLE',       $prefixeTable.'pem_'.'revisions_compatibilities' );
define( 'PEM_EXT_CAT_TABLE',    $prefixeTable.'pem_'.'extensions_categories' );
define( 'PEM_USER_TABLE',       $prefixeTable.'pem_'.'users' );
define( 'PEM_USER_INFOS_TABLE', $prefixeTable.'pem_'.'user_infos' );
define( 'PEM_LINKS_TABLE',      $prefixeTable.'pem_'.'links' );
define( 'PEM_AUTHORS_TABLE',    $prefixeTable.'pem_'.'authors' );
define( 'PEM_LANG_TABLE',       $prefixeTable.'pem_'.'languages' );
define( 'PEM_REV_LANG_TABLE',   $prefixeTable.'pem_'.'revisions_languages' );
define( 'PEM_EXT_TRANS_TABLE',  $prefixeTable.'pem_'.'extensions_translations' );
define( 'PEM_REV_TRANS_TABLE',  $prefixeTable.'pem_'.'revisions_translations' );
define( 'PEM_CAT_TRANS_TABLE',  $prefixeTable.'pem_'.'categories_translations' );
define( 'PEM_TAG_TABLE' ,       $prefixeTable.'pem_'.'tags' );
define( 'PEM_TAG_TRANS_TABLE' , $prefixeTable.'pem_'.'tags_translations' );
define( 'PEM_EXT_TAG_TABLE',    $prefixeTable.'pem_'.'extensions_tags' );
define( 'PEM_RATE_TABLE',       $prefixeTable.'pem_'.'rates' );
define( 'PEM_REVIEW_TABLE',     $prefixeTable.'pem_'.'reviews' );
define( 'PEM_REQUEST_TABLE',    $prefixeTable.'pem_'.'publication_requests' );
define('PEM_DOWNLOAD_LOG_TABLE', $prefixeTable.'pem_'.'download_log');

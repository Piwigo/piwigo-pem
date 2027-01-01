<link rel="stylesheet" type="text/css" href="{$PEM_ROOT_URL_PLUGINS}styles/css/navbar.css">

{*Start of footer tpl*}
<nav class="navbar navbar-expand-lg navbar-light bg-light justify-content-between py-3">
  
  <div class="container">
    <div class="navbar-brand brand">
      <a class="d-inline-block" href="{$PEM_ROOT_URL}">
        <img src="{$PEM_ROOT_URL_PLUGINS}images/Logo_Piwigo_Extensions.svg" alt="piwigo extensions logo in orange and grey">
      </a>
    </div>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle Navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav">
        <li class="nav-item active fw-bold">
          <a class="nav-link" href="{$PEM_ROOT_URL}index.php?timeline"><i class="icon-clock"></i>{'New releases'|translate}</a>
        </li>
{foreach from=$CATEGORIES_INFO item=category}
        <li class="nav-item active fw-bold">
          <a class="nav-link" href="{$PEM_ROOT_URL}index.php?cid={$category.cid}&page=1"><i class="{$category.icon_class}"></i>{$category.plural_name}</a>
        </li>
{/foreach}
        <li class="nav-item fw-bold position-relative" id="account-link">
          
{if $USER_STATUS != 'guest'}
          <a class="nav-link pe-0 hide-text-overflow-150" href="{$ACCOUNT_URL}"><i class="icon-user"></i>{$USER_USERNAME}</a>
          <div id="account-dropdown" class="dropdown">
            <div class="dropdown-content d-flex flex-column ">
  {if $USER_STATUS == 'webmaster' or $USER_STATUS == 'admin'}
              <a class="w-100" href="{$PEM_ROOT_URL}admin.php">{'Administration'|translate}</a>
  {/if}
              <a class="w-100" href="{$PEM_ROOT_URL}?act=logout">{'Logout'|translate}</a>
            </div>
          </div>
{else}
  <a class="nav-link pe-0" href="{$ACCOUNT_URL}"><i class="icon-user"></i>{'Login'|translate}</a>
{/if}
        </li>
      </ul>
    </div> 
  </div>
</nav>

{if $NB_PENDING_REQUESTS > 0}
<div class="container">
  <div class="alert alert-warning mt-3 mb-0" role="alert">
    <a class="alert-link" href="{$PEM_ROOT_URL}admin.php?page=plugin-piwigo_pem-pending">{$NB_PENDING_REQUESTS|translate_dec:'%d publication request pending':'%d publication requests pending'}</a>
  </div>
</div>
{/if}

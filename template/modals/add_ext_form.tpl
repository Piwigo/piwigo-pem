<section id="addExt-popin">
  <div>
    <div class="modal fade" id="addExtModal" tabindex="-1" aria-labelledby="addExtModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="addExtModalLabel"><i class="icon-circle-plus"></i>{'Add extension'|translate}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form method="POST" enctype="multipart/form-data" autocomplete="off" id="addExtForm" onsubmit="onSubmitDisplaySpinner('addExtForm');">

            <div class="modal-body">
{if !$can_create_extension}
              <p>{'Your first extension must be approved by the team before it is created. You will then be able to publish its first revision.'|translate}</p>
{/if}
              {* Extension name *}
              <div class="mb-3 form-group">
                <label for="extension_name" class="form-label w-100 ">{'Name'|translate}</label>
                <input type="text" name="extension_name" size="35" maxlength="255" value="{if isset($extension_name)}{$extension_name}{/if}" class="w-100 form-control" required autofocus/>
              </div>

{if $can_create_extension}
              {* Extension Author *}
                <input type="hidden" name="authors[]" value="{if isset($author.uid)}{$author.uid}{/if}">
{/if}

              {* Extension category *}
              <div class="mb-3 form-group">
                <label for="extension_category_select" class="col-12">{'Category'|translate}</label>
        
                <select class="form-select w-100" required id="extension_category_select" name="extension_category{if $can_create_extension}[]{/if}">
{foreach from=$CATEGORIES_INFO item=category}
                  <option value="{$category.cid}">{$category.name|translate}</option>
{/foreach}
                </select>
              </div>

{if !$can_create_extension}
              <div class="mb-3 form-group">
                <label for="extension_description" class="form-label w-100">{'Description'|translate}</label>
                <textarea id="extension_description" name="extension_description" rows="4" maxlength="1000" class="w-100 form-control" required></textarea>
              </div>

              <div class="form-group">
                <div class="form-check d-inline-block">
                  <input class="form-check-input" type="radio" name="repository_type" id="repository_type_git" value="git" checked="checked">
                  <label class="form-check-label" for="repository_type_git">Git</label>
                </div>
                <div class="ms-3 form-check d-inline-block">
                  <input class="form-check-input" type="radio" name="repository_type" id="repository_type_svn" value="svn">
                  <label class="form-check-label" for="repository_type_svn">SVN</label>
                </div>
              </div>

              <div class="mb-3 form-group">
                <label for="request_repository_url" class="form-label w-100">{'Repository URL'|translate}</label>
                <input type="text" name="repository_url" id="request_repository_url" maxlength="255" class="w-100 form-control" placeholder="https://github.com/..." pattern="(https?|svn|git)://.+" required>
                <p class="form-text">{'The source code must be public: we read it before accepting the extension.'|translate}</p>
              </div>
{/if}

            </div>

            <input type="hidden" name="pem_action" value="{if $can_create_extension}add_ext{else}request_publication{/if}">
            <input type="hidden" name="pwg_token" value="{$PWG_TOKEN}">

            <div class="modal-footer">
              <button type="button" class="btn btn-tertiary small-btn" data-bs-dismiss="modal">{'Close'|translate}</button>
              <div class="spinner-border d-none" role="status">
                <span class="visually-hidden">{'Loading...'|translate}</span>
              </div>
              <input type="submit" class="btn btn-primary small-btn" value="{if $can_create_extension}{'Create extension'|translate}{else}{'Send'|translate}{/if}" name="submit"/>
            </div>

          </form>
        </div>
      </div>
    </div>
  </div>
</section>
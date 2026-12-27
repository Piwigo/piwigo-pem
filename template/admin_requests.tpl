{combine_script id='common' load='footer' path='admin/themes/default/js/common.js'}
{combine_script id='jquery.confirm' load='footer' require='jquery' path='themes/default/js/plugins/jquery-confirm.min.js'}
{combine_css path="themes/default/js/plugins/jquery-confirm.min.css"}

{html_style}
#pemNbPending {ldelim} margin: 0 !important; padding: 0 !important; }
#pemRequests {ldelim} margin: 20px; text-align: left; }
.pem-request {ldelim} display: flex; align-items: flex-start; gap: 20px; padding: 15px 20px; margin-bottom: 10px; border-radius: 5px; background: #f3f3f3; }
.pem-request-user {ldelim} width: 200px; flex-shrink: 0; overflow-wrap: anywhere; }
.pem-request-text {ldelim} flex: 1; min-width: 0; overflow-wrap: anywhere; }
.pem-request-text p {ldelim} margin: 5px 0 0 0; padding: 0; text-align: left; white-space: pre-line; }
.pem-request-date {ldelim} width: 190px; flex-shrink: 0; }
.pem-request-reason {ldelim} margin: 5px 0 0 0; padding: 0; text-align: left; font-style: italic; white-space: pre-line; overflow-wrap: anywhere; }
.pem-request-details {ldelim} color: #777; }
.pem-request-actions {ldelim} display: flex; justify-content: flex-end; gap: 10px; width: 210px; flex-shrink: 0; }
.pem-request-actions .buttonLike {ldelim} margin: 0; cursor: pointer; }
.pem-popin {ldelim} text-align: left; }
.pem-popin label {ldelim} display: block; font-weight: bold; margin-bottom: 5px; }
.pem-popin textarea {ldelim} width: 100%; box-sizing: border-box; margin-bottom: 5px; }
{/html_style}

{footer_script require='jquery,jquery.confirm,common'}
const pem_token = '{$PWG_TOKEN}';
const pem_group_name = '{$GROUP_NAME|escape:javascript}';
const pem_str = {ldelim}
  accepted: '{'Request accepted'|translate|escape:javascript}',
  accepted_notified: '{'The extension "%s" has been created. %s has been added to the group "%s" and notified by email.'|translate|escape:javascript}',
  accepted_not_notified: '{'The extension "%s" has been created. %s has been added to the group "%s", but the notification email could not be sent.'|translate|escape:javascript}',
  reject: '{'Reject'|translate|escape:javascript}',
  reject_title: '{'Reject the request of %s'|translate|escape:javascript}',
  rejected_not_notified: '{'The request of %s has been rejected, but the notification email could not be sent.'|translate|escape:javascript}',
  reason: '{'Reason (optional)'|translate|escape:javascript}',
  reason_help: '{'The user receives an email only if you give a reason.'|translate|escape:javascript}',
  error: '{'An error occurred. The request may already be processed, please reload the page.'|translate|escape:javascript}',
  cancel: '{'Cancel'|translate|escape:javascript}',
  no_request: '{'No request'|translate|escape:javascript}',
  ok: '{'OK'|translate|escape:javascript}'
};
{literal}
// replaces each "%s" with the next value, escaped because jquery-confirm displays HTML
function pem_text(text, ...values)
{
  return text.replace(/%s/g, () => $('<div>').text(values.shift()).html());
}

function pem_alert(options, title, content, on_close)
{
  $.alert({
    ...options,
    title: title,
    content: content,
    boxWidth: '450px',
    buttons: {
      ok: { text: pem_str.ok, btnClass: 'btn-orange' }
    },
    onDestroy: on_close
  });
}

function pem_process($request, state, reason, on_success)
{
  const $buttons = $request.find('button').prop('disabled', true);

  $.ajax({
    url: 'ws.php?format=json&method=pem.requests.process',
    type: 'POST',
    dataType: 'json',
    data: {
      request_id: $request.data('id'),
      state: state,
      reason: reason,
      pwg_token: pem_token
    }
  })
  .done(function (data) {
    if ('ok' != data.stat)
    {
      pem_alert(jConfirm_warning_options, '', pem_str.error);
      $buttons.prop('disabled', false);
      return;
    }
    on_success(data.result);
  })
  .fail(function () {
    pem_alert(jConfirm_warning_options, '', pem_str.error);
    $buttons.prop('disabled', false);
  });
}

function pem_remove($request, nb_pending)
{
  // on the tab "processed", the request stays in the list, with its new state
  if ('pending' != $('#pemRequests').data('tab'))
  {
    window.location.reload();
    return;
  }

  $('#pemNbPending').text(nb_pending);
  $request.fadeOut(function () {
    $(this).remove();
    if (0 == $('.pem-request').length)
    {
      $('#pemRequests').append($('<p>').text(pem_str.no_request));
    }
  });
}

$('.pem-accept').on('click', function () {
  const $request = $(this).closest('.pem-request');

  pem_process($request, 'accepted', '', function (result) {
    pem_alert(
      result.notified ? jConfirm_alert_options : jConfirm_warning_options,
      pem_str.accepted,
      pem_text(result.notified ? pem_str.accepted_notified : pem_str.accepted_not_notified, result.extension_name, result.username, pem_group_name),
      () => pem_remove($request, result.nb_pending)
    );
  });
});

$('.pem-reject').on('click', function () {
  const $request = $(this).closest('.pem-request');

  $.confirm({
    ...jConfirm_confirm_with_content_options,
    title: pem_text(pem_str.reject_title, $request.data('username')),
    boxWidth: '500px',
    // a click outside must not lose the text
    backgroundDismiss: false,
    content: '<div class="pem-popin"><label for="pemReason">' + pem_text(pem_str.reason) + '</label>'
      + '<textarea id="pemReason" rows="4"></textarea>'
      + '<div class="pem-request-details">' + pem_text(pem_str.reason_help) + '</div></div>',
    buttons: {
      reject: {
        text: pem_str.reject,
        btnClass: 'btn-red',
        action: function () {
          const reason = this.$content.find('textarea').val().trim();

          pem_process($request, 'rejected', reason, function (result) {
            if ('' != reason && !result.notified)
            {
              pem_alert(jConfirm_warning_options, '', pem_text(pem_str.rejected_not_notified, result.username));
            }
            pem_remove($request, result.nb_pending);
          });
        }
      },
      cancel: { text: pem_str.cancel }
    }
  });
});
{/literal}
{/footer_script}

<div id="pemRequests" data-tab="{$TAB}">
{if empty($REQUESTS)}
  <p>{'No request'|translate}</p>
{/if}
{foreach from=$REQUESTS item=request}
  <div class="pem-request" data-id="{$request.ID}" data-username="{$request.USERNAME|escape:html}">
    <div class="pem-request-user">
      <a href="{$request.U_PROFILE}" target="_blank"><strong>{$request.USERNAME|escape:html}</strong></a> #{$request.USER_ID}
      <div class="pem-request-details">{$request.EMAIL|escape:html}<br>{'registered on %s'|translate:$request.REGISTERED_ON}</div>
    </div>
    <div class="pem-request-text">
      <strong>{$request.EXTENSION_NAME|escape:html}</strong> <span class="pem-request-details">({$request.CATEGORY|escape:html})</span>
      <p>{$request.DESCRIPTION|escape:html}</p>
      <p><a href="{$request.REPOSITORY_URL|escape:html}" target="_blank" rel="noopener noreferrer">{$request.REPOSITORY_URL|escape:html}</a></p>
{if !empty($request.U_EXTENSION)}
      <p><a href="{$request.U_EXTENSION}" target="_blank">{'See the extension'|translate} (eid={$request.EXTENSION_ID})</a></p>
{/if}
    </div>
    <div class="pem-request-date">
      {$request.CREATED_ON}
{if 'pending' != $request.STATE}
      <div class="pem-request-details"><strong>{$request.STATE|translate}</strong> {'by %s'|translate:($request.PROCESSED_BY|escape:html)}<br>{$request.PROCESSED_ON}</div>
  {if '' != $request.REASON}
      <p class="pem-request-reason">{$request.REASON|escape:html}</p>
  {/if}
{/if}
    </div>
    <div class="pem-request-actions">
{if 'accepted' != $request.STATE}
      <button type="button" class="buttonLike pem-accept"><i class="icon-ok"></i> {'Accept'|translate}</button>
{/if}
{if 'pending' == $request.STATE}
      <button type="button" class="buttonLike pem-reject"><i class="icon-cancel"></i> {'Reject'|translate}</button>
{/if}
    </div>
  </div>
{/foreach}
</div>

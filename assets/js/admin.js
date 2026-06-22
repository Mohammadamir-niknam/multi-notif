// FILE: assets/js/admin.js (FULL UPDATE)

jQuery(function ($) {
  function printResult(data) {
    const output = typeof data === 'string' ? data : JSON.stringify(data, null, 2);
    $('#mn_result').text(output);
  }

  $(document).on('click', '#mn_check_token_btn', function (e) {
    e.preventDefault();

    const provider = $('#mn_provider').val();

    printResult({ loading: true, action: 'check_token', provider });

    $.post(MultiNotifAdmin.ajaxUrl, {
      action: 'multi_notif_provider_check_token',
      nonce: MultiNotifAdmin.nonce,
      provider: provider
    })
      .done(function (res) {
        printResult(res);
      })
      .fail(function (xhr) {
        printResult({
          success: false,
          status: xhr.status,
          error: xhr.responseText || 'Request failed'
        });
      });
  });

  $(document).on('click', '#mn_send_test_btn', function (e) {
    e.preventDefault();

    const provider = $('#mn_provider').val();
    const chatId = $('#mn_chat_id').val();
    const text = $('#mn_text').val();

    printResult({ loading: true, action: 'send_test', provider, chat_id: chatId });

    $.post(MultiNotifAdmin.ajaxUrl, {
      action: 'multi_notif_provider_send_test',
      nonce: MultiNotifAdmin.nonce,
      provider: provider,
      chat_id: chatId,
      text: text
    })
      .done(function (res) {
        printResult(res);
      })
      .fail(function (xhr) {
        printResult({
          success: false,
          status: xhr.status,
          error: xhr.responseText || 'Request failed'
        });
      });
  });
});

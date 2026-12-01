jQuery(function ($) {
  'use strict';

  $(document).on('click', '.orch-select-image', function (event) {
    event.preventDefault();
    var $field = $(this).closest('.orch-image-field');
    var frame = wp.media({
      title: 'Выберите изображение',
      button: { text: 'Использовать изображение' },
      library: { type: 'image' },
      multiple: false
    });

    frame.on('select', function () {
      var attachment = frame.state().get('selection').first().toJSON();
      var url = attachment.url || '';
      $field.find('.orch-image-url').val(url).trigger('change');
      $field.find('.orch-image-preview').attr('src', url).prop('hidden', !url);
    });
    frame.open();
  });

  $(document).on('click', '.orch-remove-image', function (event) {
    event.preventDefault();
    var $field = $(this).closest('.orch-image-field');
    $field.find('.orch-image-url').val('').trigger('change');
    $field.find('.orch-image-preview').attr('src', '').prop('hidden', true);
  });

  $(document).on('input change', '.orch-image-url', function () {
    var value = $(this).val();
    $(this).closest('.orch-image-field').find('.orch-image-preview').attr('src', value).prop('hidden', !value);
  });
});

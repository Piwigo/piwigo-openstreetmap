(function ($) {
  'use strict';

  const editors = new Map();
  const read = (editor) => [editor.latitude.val().trim(), editor.longitude.val().trim()];
  const isDirty = (editor, [latitude, longitude] = read(editor)) =>
    latitude !== editor.saved[0] || longitude !== editor.saved[1];

  // Piwigo calls this hook after saving the other fields of the photo.
  window['piwigo-openstreetmap_batchManagerSave'] = function (pictureId) {
    const editor = editors.get(String(pictureId));
    if (!editor || editor.pending) return;

    const pair = read(editor);
    if (!isDirty(editor, pair)) return;
    const [latitude, longitude] = pair;
    const clear = latitude === '' && longitude === '';
    const request = {
      method: 'osm.geo.setCoordinates',
      image_id: pictureId,
      operation: clear ? 'delete' : 'set',
      pwg_token: $('input[name=pwg_token]').val()
    };
    if (!clear) Object.assign(request, { latitude, longitude });

    editor.pending = true;
    editor.status.text(editor.status.data('saving'));
    const showError = (code) => {
      const message = code === 400 ? 'invalid' : ([401, 403, 404].includes(code) ? 'denied' : 'failed');
      editor.status.text(editor.status.data(message));
    };
    $.ajax({ url: 'ws.php?format=json', method: 'POST', dataType: 'json', data: request })
      .done((response) => {
        if (response.stat === 'ok') {
          editor.saved = pair;
          editor.latitude.add(editor.longitude).prop('disabled', true);
          editor.status.text(editor.status.data(response.result.updated ? 'saved' : 'preserved'));
        } else {
          showError(Number(response.err));
        }
      })
      .fail((xhr) => showError(Number(xhr.responseJSON?.err || xhr.status)))
      .always(() => {
        editor.pending = false;
        if (isDirty(editor)) showUnsavedLocalBadge(pictureId);
      });
  };

  $(function () {
    $('fieldset.elementEdit').each(function () {
      const row = $(this);
      const pictureId = row.data('image_id');
      const latitude = row.find('.osm-gps-latitude');
      const longitude = row.find('.osm-gps-longitude');
      if (!latitude.length || !longitude.length) return;

      const editor = { latitude, longitude, status: row.find('.osm-gps-status') };
      editor.saved = read(editor);
      editors.set(String(pictureId), editor);
      latitude.add(longitude).on('input change', () => {
        if (!editor.pending) editor.status.empty();
        if (isDirty(editor)) showUnsavedLocalBadge(pictureId);
      });
      row.find('.osm-map-' + pictureId).qleaflet();
    });
  });
})(jQuery);

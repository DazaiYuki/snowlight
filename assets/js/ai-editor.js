(function (wp, labels) {
  'use strict';
  if (!wp || !labels || !wp.element || !wp.data || !wp.plugins || !wp.components || !wp.components.SelectControl) return;
  var el = wp.element.createElement;
  var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
  if (!Panel) return;
  var helpId = 'snowlight-ai-editor-help';
  function Settings() {
    var meta = wp.data.useSelect(function (select) {
      return select('core/editor').getEditedPostAttribute('meta');
    }, []);
    if (!meta) return null;
    var describedBy = labels.help ? helpId : undefined;
    var options = Object.keys(labels.choices).map(function (value) {
      return {value: value, label: labels.choices[value]};
    });
    return el(Panel, {name: 'preferences', title: labels.title},
      el('div', {style: {display: 'flex', flexDirection: 'column', gap: '12px', minWidth: 0}},
        Object.keys(labels.fields).map(function (kind) {
          var key = '_snowlight_ai_' + kind + '_mode';
          return el(wp.components.SelectControl, {
            key: key, label: labels.fields[kind], value: meta[key] || 'inherit',
            options: options,
            'aria-describedby': describedBy,
            onChange: function (value) {
              var change = {};
              change[key] = value;
              wp.data.dispatch('core/editor').editPost({meta: change});
            },
            __next40pxDefaultSize: true, __nextHasNoMarginBottom: true
          });
        }),
        labels.help ? el('p', {
          id: helpId,
          className: 'components-base-control__help',
          style: {margin: 0}
        }, labels.help) : null));
  }
  wp.plugins.registerPlugin('snowlight-ai', {render: Settings});
}(window.wp, window.snowlightAIEditor));

(function ($, Drupal, drupalSettings) {
  // Loop through terms array and highlight.
  const terms = drupalSettings.search_term
  terms.forEach(item=>{
    $('.card-body a div span').highlight(item, {
      wholeWord: false // or false
    });
  });
})(jQuery, Drupal, drupalSettings);

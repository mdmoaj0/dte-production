(function ($) {
  if (typeof inlineEditPost === "undefined") {
    return;
  }

  var edit = inlineEditPost.edit;
  var keys = [
    "seo_title",
    "meta_description",
    "meta_keywords",
    "og_title",
    "og_description",
    "canonical",
  ];

  inlineEditPost.edit = function (id) {
    edit.apply(this, arguments);

    var postId = typeof id === "object" ? parseInt(this.getId(id), 10) : parseInt(id, 10);
    if (!postId) {
      return;
    }

    var $row = $("#post-" + postId);
    var $edit = $("#edit-" + postId);

    keys.forEach(function (key) {
      var value = $row.find(".dte-seo-" + key).val();
      $edit.find('[name="dte_' + key + '"]').val(value || "");
    });
  };
})(jQuery);

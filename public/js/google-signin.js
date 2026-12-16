/* The Google button. The note Google hands back is posted as an ordinary
   form, so the server answers with an ordinary page. */
(function () {
  var door = document.getElementById('g-door');
  if (!door) return;
  var d = door.dataset;

  function send(answer) {
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = d.post;
    var fields = { _token: d.token, credential: answer.credential, next: d.next };
    Object.keys(fields).forEach(function (name) {
      var input = document.createElement('input');
      input.type = 'hidden';
      input.name = name;
      input.value = fields[name];
      form.appendChild(input);
    });
    // On the body, not in place: at the checkout the button sits in a form.
    document.body.appendChild(form);
    form.submit();
  }

  var s = document.createElement('script');
  s.src = 'https://accounts.google.com/gsi/client?hl=' + d.lang;
  s.async = true;
  s.onload = function () {
    door.hidden = false;
    var box = document.getElementById('g-door-button');
    google.accounts.id.initialize({ client_id: d.client, nonce: d.nonce, callback: send });
    google.accounts.id.renderButton(box, {
      type: 'standard', theme: 'outline', size: 'large', shape: 'pill',
      text: d.words, logo_alignment: 'center', locale: d.lang,
      width: Math.max(200, Math.min(400, Math.floor(box.clientWidth)))
    });
  };
  document.head.appendChild(s);
})();

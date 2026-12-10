document.addEventListener('submit' ,function (e) {
   var form = e.target;

   if (form.method.toLowerCase() !== 'post') {
       return;
   }
   var boutton = e.submitter;
   if (!boutton) return;
   setTimeout(function () {
      boutton.disabled = true;
   },0)
});
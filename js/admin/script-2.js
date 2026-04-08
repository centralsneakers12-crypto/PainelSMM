$(document).ready(function(){
    

  var site_url  = $('head base').attr('href');
  
  
    $("#minPriceCheckbox").click(function(){
        alert("danger");
    });

  $(document).on('submit', 'form[data-xhr]', function(event){
      event.preventDefault();
      var action    = $(this).attr('action');
      var method    = $(this).attr('method');
      var formData  = new FormData($(this)[0]);
        $.ajax({
          url:  action,
          type: method,
          dataType: 'json',
          data: formData,
          cache: false,
          contentType: false,
          processData: false
        })
        .done(function(result){
              /* İşlem başarılı, dönen sonucu ekrana bastır */
                if (typeof result === "string") {
                  try { result = JSON.parse(result); } catch (e) { result = {}; }
                }
                var status = result.s || result.t || "error";
                var heading = (status === "error") ? "Malsucedido" : "Bem-sucedido";
          $.toast({
              heading: heading,
              text: result.m || "Falha na solicitação",
              icon: status,
              loader: true,
              loaderBg: "#0a007b9b"
          });
          if (result.r!=null) {
            if( result.time ==null ){ result.time = 3; }
               /* Yönlendirilecek adres boş değil ise yönlendir */
            setTimeout(function(){
              window.location.href  = result.r;
            },result.time*1000);
          }

        })
        .fail(function(jqXHR){
             /* Ajax işlemi başarısız, hata bas */
             var text = "Falha na solicitação";
             if (jqXHR && jqXHR.responseText) {
               text = jqXHR.responseText;
             }
             $.toast({
                 heading: 'Error!',
                 text: text,
                 icon: 'error',
                 loader: true,
                 loaderBg: "#0a007b9b"
             });
        })
  });


    
  $("#delete-row").click(function(){
    var action = $(this).attr("data-url");
    swal({
      title: "Tem certeza de que deseja excluí-lo?",
      text: "Se você confirmar que este conteúdo será excluído, talvez não seja possível recuperá-lo.",
      icon: "warning",
      buttons: true,
      dangerMode: true,
      buttons: ["Close", "Yes, I am sure!"],
    })
    .then((willDelete) => {
      if (willDelete) {
        $.ajax({
          url:  action,
          type: "GET",
          dataType: "json",
          cache: false,
          contentType: false,
          processData: false
        })
        .done(function(result){
          if (typeof result === "string") {
            try { result = JSON.parse(result); } catch (e) { result = {}; }
          }
          var status = result.s || result.t || "error";
          var heading = (status === "error") ? "Malsucedido" : "Bem-sucedido";
            $.toast({
                heading: heading,
                text: result.m || "Falha na solicitação",
                icon: status,
                loader: true,
                loaderBg: "#0a007b9b"
            });
            if (result.r!=null) {
              if( result.time ==null ){ result.time = 3; }
              setTimeout(function(){
                window.location.href  = result.r;
              },result.time*1000);
            }
        })
        .fail(function(jqXHR){
          var text = "Falha na solicitação";
          if (jqXHR && jqXHR.responseText) {
            text = jqXHR.responseText;
          }
          $.toast({
              heading: "Malsucedido",
              text: text,
              icon: "error",
              loader: true,
              loaderBg: "#0a007b9b"
          });
        });
        /* İçerik silinmesi onaylandı */
      } else {
        $.toast({
            heading: "Malsucedido",
            text: "Solicitação de exclusão negada",
            icon: "error",
            loader: true,
            loaderBg: "#0a007b9b"
        });
      }
    });
  });

});

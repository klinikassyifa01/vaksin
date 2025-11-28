<?php
/**
 * Shared Footer Template
 * Closes .site-content wrapper and outputs global footer & scripts.
 */
?>
</div><!-- /.site-content -->
<footer class="site-footer">
  <div class="footer-inner">
    <div><strong>Pelayanan Vaksinasi</strong> &mdash; Klinik Asy-Syifa'</div>
    <div><span id="footer-datetime"></span></div>
    <div>&copy; <span id="footer-year"></span> Built <span style="color:#ff6b6b"></span> by ajibwd / wyrbCode</div>
  </div>
</footer>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script>
(function(){
  function upd(){
    var now=new Date();
    var elDT=document.getElementById('footer-datetime');
    if(elDT){
      elDT.textContent = now.toLocaleString('id-ID',{weekday:'short',year:'numeric',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}) + ' WIB';
    }
    var elY=document.getElementById('footer-year');
    if(elY){ elY.textContent = now.getFullYear(); }
  }
  upd(); setInterval(upd,1000);
})();
</script>
</body>
</html>

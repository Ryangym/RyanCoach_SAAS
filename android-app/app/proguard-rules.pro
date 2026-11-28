# Mantém a ponte JavaScript usada para salvar PDFs gerados pelo site (html2pdf.js)
-keepclassmembers class com.ryanborges.ryancoach.MainActivity$AndroidDownloadBridge {
    @android.webkit.JavascriptInterface <methods>;
}

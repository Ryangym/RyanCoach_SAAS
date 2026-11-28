package com.ryanborges.ryancoach

import android.annotation.SuppressLint
import android.app.Activity
import android.app.DownloadManager
import android.content.ContentValues
import android.content.Context
import android.content.Intent
import android.graphics.Bitmap
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.provider.MediaStore
import android.util.Base64
import android.view.View
import android.webkit.CookieManager
import android.webkit.JavascriptInterface
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Button
import android.widget.FrameLayout
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import java.io.File
import java.io.FileOutputStream

class MainActivity : AppCompatActivity() {

    private lateinit var webView: WebView
    private lateinit var swipeRefresh: SwipeRefreshLayout
    private lateinit var topProgressBar: ProgressBar
    private lateinit var splashOverlay: LinearLayout
    private lateinit var offlineOverlay: LinearLayout
    private lateinit var fullscreenContainer: FrameLayout

    private var fileUploadCallback: ValueCallback<Array<Uri>>? = null
    private var cameraPhotoUri: Uri? = null

    private var customView: View? = null
    private var customViewCallback: WebChromeClient.CustomViewCallback? = null

    private var hasLoadedFirstPage = false
    private var pageHasError = false
    private var lastBackPressTime = 0L

    private val fileChooserLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { result ->
        val callback = fileUploadCallback
        fileUploadCallback = null
        if (callback == null) return@registerForActivityResult

        val results: Array<Uri>? = when {
            result.resultCode != Activity.RESULT_OK -> null
            result.data?.clipData != null -> {
                val clip = result.data!!.clipData!!
                Array(clip.itemCount) { index -> clip.getItemAt(index).uri }
            }
            result.data?.data != null -> arrayOf(result.data!!.data!!)
            cameraPhotoUri != null -> arrayOf(cameraPhotoUri!!)
            else -> null
        }

        callback.onReceiveValue(results)
        cameraPhotoUri = null
    }

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        webView = findViewById(R.id.webView)
        swipeRefresh = findViewById(R.id.swipeRefresh)
        topProgressBar = findViewById(R.id.topProgressBar)
        splashOverlay = findViewById(R.id.splashOverlay)
        offlineOverlay = findViewById(R.id.offlineOverlay)
        fullscreenContainer = findViewById(R.id.fullscreenContainer)

        val btnRetry: Button = findViewById(R.id.btnRetry)
        btnRetry.setOnClickListener {
            if (isNetworkAvailable()) {
                offlineOverlay.visibility = View.GONE
                if (webView.url.isNullOrBlank()) {
                    webView.loadUrl(BuildConfig.APP_URL)
                } else {
                    webView.reload()
                }
            } else {
                Toast.makeText(this, R.string.offline_title, Toast.LENGTH_SHORT).show()
            }
        }

        setupSwipeRefresh()
        setupWebView()
        setupBackNavigation()

        if (savedInstanceState != null) {
            webView.restoreState(savedInstanceState)
            hideSplash()
        } else if (isNetworkAvailable()) {
            webView.loadUrl(BuildConfig.APP_URL)
        } else {
            hideSplash()
            offlineOverlay.visibility = View.VISIBLE
        }
    }

    private fun setupSwipeRefresh() {
        swipeRefresh.setColorSchemeColors(
            ContextCompat.getColor(this, R.color.rc_gold),
            ContextCompat.getColor(this, R.color.rc_red)
        )
        swipeRefresh.setProgressBackgroundColorSchemeColor(
            ContextCompat.getColor(this, R.color.rc_bg_dark)
        )
        swipeRefresh.setOnRefreshListener {
            if (isNetworkAvailable()) {
                offlineOverlay.visibility = View.GONE
                webView.reload()
            } else {
                swipeRefresh.isRefreshing = false
                offlineOverlay.visibility = View.VISIBLE
            }
        }

        // Ativa o pull-to-refresh apenas quando a página estiver no topo
        webView.viewTreeObserver.addOnScrollChangedListener {
            swipeRefresh.isEnabled = (webView.scrollY == 0 && customView == null)
        }
    }

    @SuppressLint("SetJavaScriptEnabled")
    private fun setupWebView() {
        val cookieManager = CookieManager.getInstance()
        cookieManager.setAcceptCookie(true)
        cookieManager.setAcceptThirdPartyCookies(webView, true)

        with(webView.settings) {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            allowFileAccess = true
            allowContentAccess = true
            loadWithOverviewMode = true
            useWideViewPort = true
            builtInZoomControls = false
            displayZoomControls = false
            setSupportZoom(false)
            mediaPlaybackRequiresUserGesture = false
            mixedContentMode = WebSettings.MIXED_CONTENT_COMPATIBILITY_MODE
            cacheMode = WebSettings.LOAD_DEFAULT
            // Identifica o App Android para o site ocultar banners de "Baixar App"
            userAgentString = "$userAgentString RyanCoachApp/1.0"
        }

        webView.setBackgroundColor(ContextCompat.getColor(this, R.color.rc_bg_dark))
        webView.addJavascriptInterface(AndroidDownloadBridge(), "RyanCoachAndroid")

        webView.webViewClient = object : WebViewClient() {

            override fun shouldOverrideUrlLoading(
                view: WebView?,
                request: WebResourceRequest?
            ): Boolean {
                // Permite carregamento normal dentro de iframes (ex.: vídeos YouTube embutidos)
                if (request?.isForMainFrame == false) return false

                val uri = request?.url ?: return false
                val scheme = uri.scheme?.lowercase() ?: return false
                val host = uri.host?.lowercase().orEmpty()

                // Mantém o domínio do Ryan Coach dentro do aplicativo
                val appHost = BuildConfig.APP_HOST.lowercase()
                if ((scheme == "https" || scheme == "http") &&
                    (host == appHost || host.endsWith(".$appHost"))
                ) {
                    return false
                }

                // Links externos (WhatsApp, Instagram, YouTube, TikTok, Telegram, tel, mailto)
                openExternalUri(uri)
                return true
            }

            override fun onPageStarted(view: WebView?, url: String?, favicon: Bitmap?) {
                super.onPageStarted(view, url, favicon)
                pageHasError = false
                topProgressBar.visibility = View.VISIBLE
            }

            override fun onPageFinished(view: WebView?, url: String?) {
                super.onPageFinished(view, url)
                topProgressBar.visibility = View.GONE
                swipeRefresh.isRefreshing = false
                if (!pageHasError) {
                    offlineOverlay.visibility = View.GONE
                }
                CookieManager.getInstance().flush()
                injectBlobDownloadHook()
                hideSplash()
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: WebResourceError?
            ) {
                super.onReceivedError(view, request, error)
                if (request?.isForMainFrame == true) {
                    pageHasError = true
                    swipeRefresh.isRefreshing = false
                    topProgressBar.visibility = View.GONE
                    hideSplash()
                    offlineOverlay.visibility = View.VISIBLE
                }
            }
        }

        webView.webChromeClient = object : WebChromeClient() {

            override fun onProgressChanged(view: WebView?, newProgress: Int) {
                topProgressBar.progress = newProgress
                if (newProgress >= 100) {
                    topProgressBar.visibility = View.GONE
                }
            }

            override fun onShowFileChooser(
                webView: WebView?,
                filePathCallback: ValueCallback<Array<Uri>>?,
                fileChooserParams: FileChooserParams?
            ): Boolean {
                fileUploadCallback?.onReceiveValue(null)
                fileUploadCallback = filePathCallback

                val galleryIntent = Intent(Intent.ACTION_GET_CONTENT).apply {
                    addCategory(Intent.CATEGORY_OPENABLE)
                    type = fileChooserParams?.acceptTypes
                        ?.firstOrNull { it.isNotBlank() }
                        ?: "image/*"
                    if (fileChooserParams?.mode == FileChooserParams.MODE_OPEN_MULTIPLE) {
                        putExtra(Intent.EXTRA_ALLOW_MULTIPLE, true)
                    }
                }

                val extraIntents = mutableListOf<Intent>()
                val cameraIntent = createCameraCaptureIntent()
                if (cameraIntent != null) {
                    extraIntents.add(cameraIntent)
                }

                val chooser = Intent(Intent.ACTION_CHOOSER).apply {
                    putExtra(Intent.EXTRA_INTENT, galleryIntent)
                    putExtra(Intent.EXTRA_TITLE, getString(R.string.choose_file))
                    if (extraIntents.isNotEmpty()) {
                        putExtra(Intent.EXTRA_INITIAL_INTENTS, extraIntents.toTypedArray())
                    }
                }

                return try {
                    fileChooserLauncher.launch(chooser)
                    true
                } catch (e: Exception) {
                    fileUploadCallback = null
                    false
                }
            }

            override fun onShowCustomView(view: View?, callback: CustomViewCallback?) {
                if (customView != null) {
                    callback?.onCustomViewHidden()
                    return
                }
                customView = view
                customViewCallback = callback
                fullscreenContainer.addView(view)
                fullscreenContainer.visibility = View.VISIBLE
                swipeRefresh.visibility = View.GONE
            }

            override fun onHideCustomView() {
                val view = customView ?: return
                fullscreenContainer.removeView(view)
                fullscreenContainer.visibility = View.GONE
                swipeRefresh.visibility = View.VISIBLE
                customViewCallback?.onCustomViewHidden()
                customView = null
                customViewCallback = null
            }
        }

        webView.setDownloadListener { url, userAgent, contentDisposition, mimeType, _ ->
            if (url.startsWith("blob:") || url.startsWith("data:")) {
                val safeName = URLUtil.guessFileName(url, contentDisposition, mimeType)
                    .ifBlank { "RyanCoach_Arquivo.pdf" }
                fetchBlobFromWebView(url, safeName, mimeType ?: "application/pdf")
                return@setDownloadListener
            }

            try {
                val fileName = URLUtil.guessFileName(url, contentDisposition, mimeType)
                val cookies = CookieManager.getInstance().getCookie(url)
                val request = DownloadManager.Request(Uri.parse(url)).apply {
                    setMimeType(mimeType)
                    if (!cookies.isNullOrBlank()) {
                        addRequestHeader("Cookie", cookies)
                    }
                    addRequestHeader("User-Agent", userAgent)
                    setTitle(fileName)
                    setDescription(getString(R.string.app_name))
                    setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                    setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName)
                }
                val dm = getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
                dm.enqueue(request)
                Toast.makeText(this, R.string.download_started, Toast.LENGTH_SHORT).show()
            } catch (e: Exception) {
                openExternalUri(Uri.parse(url))
            }
        }
    }

    private fun setupBackNavigation() {
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (customView != null) {
                    webView.webChromeClient?.onHideCustomView()
                    return
                }
                if (webView.canGoBack()) {
                    webView.goBack()
                    return
                }
                val now = System.currentTimeMillis()
                if (now - lastBackPressTime < 2000L) {
                    finish()
                } else {
                    lastBackPressTime = now
                    Toast.makeText(
                        this@MainActivity,
                        R.string.press_back_again,
                        Toast.LENGTH_SHORT
                    ).show()
                }
            }
        })
    }

    private fun createCameraCaptureIntent(): Intent? {
        return try {
            val imagesDir = File(cacheDir, "images").apply { mkdirs() }
            val photoFile = File.createTempFile("rc_photo_", ".jpg", imagesDir)
            val uri = FileProvider.getUriForFile(
                this,
                "${applicationContext.packageName}.fileprovider",
                photoFile
            )
            cameraPhotoUri = uri
            Intent(MediaStore.ACTION_IMAGE_CAPTURE).apply {
                putExtra(MediaStore.EXTRA_OUTPUT, uri)
                addFlags(Intent.FLAG_GRANT_WRITE_URI_PERMISSION)
            }
        } catch (e: Exception) {
            cameraPhotoUri = null
            null
        }
    }

    private fun openExternalUri(uri: Uri) {
        try {
            val intent = Intent(Intent.ACTION_VIEW, uri).apply {
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            startActivity(intent)
        } catch (_: Exception) {
            // Nenhum aplicativo instalado para lidar com este link
        }
    }

    private fun hideSplash() {
        if (hasLoadedFirstPage) return
        hasLoadedFirstPage = true
        splashOverlay.animate()
            .alpha(0f)
            .setDuration(250L)
            .withEndAction {
                splashOverlay.visibility = View.GONE
            }
            .start()
    }

    private fun isNetworkAvailable(): Boolean {
        val cm = getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
        val network = cm.activeNetwork ?: return false
        val capabilities = cm.getNetworkCapabilities(network) ?: return false
        return capabilities.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET)
    }

    /**
     * Intercepta downloads em memória (blob:/data:) como os PDFs gerados pelo html2pdf.js
     * e envia o conteúdo Base64 para a ponte nativa salvar em Downloads.
     */
    private fun injectBlobDownloadHook() {
        val script = """
            (function() {
                if (window.__rcBlobHookInstalled) return;
                window.__rcBlobHookInstalled = true;
                document.addEventListener('click', function(e) {
                    var a = e.target && e.target.closest ? e.target.closest('a[download]') : null;
                    if (!a || !a.href) return;
                    if (a.href.indexOf('blob:') === 0 || a.href.indexOf('data:') === 0) {
                        e.preventDefault();
                        var name = a.getAttribute('download') || 'RyanCoach_Ficha.pdf';
                        fetch(a.href).then(function(r) { return r.blob(); }).then(function(blob) {
                            var reader = new FileReader();
                            reader.onloadend = function() {
                                if (window.RyanCoachAndroid && reader.result) {
                                    window.RyanCoachAndroid.saveBase64File(reader.result, name, blob.type || 'application/pdf');
                                }
                            };
                            reader.readAsDataURL(blob);
                        });
                    }
                }, true);
            })();
        """.trimIndent()
        webView.evaluateJavascript(script, null)
    }

    private fun fetchBlobFromWebView(blobUrl: String, fileName: String, mimeType: String) {
        val escapedUrl = blobUrl.replace("'", "\\'")
        val escapedName = fileName.replace("'", "\\'")
        val escapedMime = mimeType.replace("'", "\\'")
        val script = """
            (function() {
                fetch('$escapedUrl').then(function(r) { return r.blob(); }).then(function(blob) {
                    var reader = new FileReader();
                    reader.onloadend = function() {
                        if (window.RyanCoachAndroid && reader.result) {
                            window.RyanCoachAndroid.saveBase64File(reader.result, '$escapedName', blob.type || '$escapedMime');
                        }
                    };
                    reader.readAsDataURL(blob);
                });
            })();
        """.trimIndent()
        webView.evaluateJavascript(script, null)
    }

    inner class AndroidDownloadBridge {
        @JavascriptInterface
        fun saveBase64File(dataUrl: String, fileName: String, mimeType: String) {
            try {
                val base64Part = dataUrl.substringAfter("base64,", dataUrl)
                val bytes = Base64.decode(base64Part, Base64.DEFAULT)
                val safeName = fileName.replace(Regex("[^a-zA-Z0-9._-]"), "_")
                    .ifBlank { "RyanCoach_Arquivo.pdf" }

                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                    val values = ContentValues().apply {
                        put(MediaStore.Downloads.DISPLAY_NAME, safeName)
                        put(MediaStore.Downloads.MIME_TYPE, mimeType.ifBlank { "application/pdf" })
                        put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS)
                    }
                    val uri = contentResolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
                    if (uri != null) {
                        contentResolver.openOutputStream(uri)?.use { it.write(bytes) }
                    }
                } else {
                    @Suppress("DEPRECATION")
                    val downloadsDir = Environment.getExternalStoragePublicDirectory(Environment.DIRECTORY_DOWNLOADS)
                    if (!downloadsDir.exists()) downloadsDir.mkdirs()
                    FileOutputStream(File(downloadsDir, safeName)).use { it.write(bytes) }
                }

                runOnUiThread {
                    Toast.makeText(
                        this@MainActivity,
                        getString(R.string.download_saved, safeName),
                        Toast.LENGTH_LONG
                    ).show()
                }
            } catch (_: Exception) {
                runOnUiThread {
                    Toast.makeText(this@MainActivity, R.string.download_error, Toast.LENGTH_SHORT).show()
                }
            }
        }
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        webView.saveState(outState)
    }

    override fun onPause() {
        super.onPause()
        CookieManager.getInstance().flush()
        webView.onPause()
    }

    override fun onResume() {
        super.onResume()
        webView.onResume()
    }

    override fun onDestroy() {
        webView.destroy()
        super.onDestroy()
    }
}

import java.net.URI

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

val appUrl: String = (project.findProperty("APP_URL") as String?)
    ?.takeIf { it.isNotBlank() }
    ?: "https://ryanborges.com/login.php"

val appHost: String = runCatching { URI(appUrl).host?.removePrefix("www.") }
    .getOrNull()
    ?.takeIf { it.isNotBlank() }
    ?: "ryanborges.com"

android {
    namespace = "com.ryanborges.ryancoach"
    compileSdk = 34

    defaultConfig {
        applicationId = "com.ryanborges.ryancoach"
        minSdk = 24
        targetSdk = 34
        versionCode = 1
        versionName = "1.0.0"

        buildConfigField("String", "APP_URL", "\"$appUrl\"")
        buildConfigField("String", "APP_HOST", "\"$appHost\"")
    }

    signingConfigs {
        val keystorePath = System.getenv("RYANCOACH_KEYSTORE_PATH")
        val keystorePassword = System.getenv("RYANCOACH_KEYSTORE_PASSWORD")
        val keyAliasEnv = System.getenv("RYANCOACH_KEY_ALIAS")
        val keyPasswordEnv = System.getenv("RYANCOACH_KEY_PASSWORD")

        if (!keystorePath.isNullOrBlank() &&
            !keystorePassword.isNullOrBlank() &&
            !keyAliasEnv.isNullOrBlank() &&
            !keyPasswordEnv.isNullOrBlank()
        ) {
            create("release") {
                storeFile = file(keystorePath)
                storePassword = keystorePassword
                keyAlias = keyAliasEnv
                keyPassword = keyPasswordEnv
            }
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = false
            isShrinkResources = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
            signingConfig = signingConfigs.findByName("release") ?: signingConfigs.getByName("debug")
        }
        debug {
            applicationIdSuffix = ".debug"
            versionNameSuffix = "-debug"
        }
    }

    buildFeatures {
        buildConfig = true
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }
}

dependencies {
    implementation("androidx.core:core-ktx:1.13.1")
    implementation("androidx.appcompat:appcompat:1.7.0")
    implementation("androidx.swiperefreshlayout:swiperefreshlayout:1.1.0")
    implementation("androidx.webkit:webkit:1.11.0")
    implementation("com.google.android.material:material:1.12.0")
}

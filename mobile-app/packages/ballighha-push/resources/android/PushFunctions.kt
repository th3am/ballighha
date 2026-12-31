package com.ballighha.push

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.content.Context
import android.content.pm.PackageManager
import android.os.Handler
import android.os.Looper
import androidx.core.app.ActivityCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import androidx.fragment.app.FragmentActivity
import com.google.firebase.messaging.FirebaseMessaging
import com.nativephp.mobile.bridge.BridgeFunction
import java.util.UUID

internal const val CHANNEL = "ballighha_announcements"
internal fun prefs(context: Context) = context.getSharedPreferences("ballighha_push", Context.MODE_PRIVATE)
internal fun permitted(context: Context) = ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) == PackageManager.PERMISSION_GRANTED && NotificationManagerCompat.from(context).areNotificationsEnabled()

fun registerBallighhaPush(context: Context) {
    val manager = context.getSystemService(NotificationManager::class.java)
    manager.createNotificationChannel(NotificationChannel(CHANNEL, "تنبيهات بلّغها", NotificationManager.IMPORTANCE_DEFAULT))
    if (prefs(context).getBoolean("enabled", false)) {
        FirebaseMessaging.getInstance().isAutoInitEnabled = true
        refreshToken(context)
    }
}

internal fun refreshToken(context: Context) {
    FirebaseMessaging.getInstance().token.addOnSuccessListener { token ->
        prefs(context).edit().putString("token", token).apply()
    }
}

object PushFunctions {
    class Status(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val store = prefs(activity)
            val id = store.getString("installation_id", null) ?: UUID.randomUUID().toString().also {
                store.edit().putString("installation_id", it).apply()
            }
            val granted = permitted(activity)
            if (granted && (store.getBoolean("enabled", false) || store.getBoolean("requesting", false))) refreshToken(activity)
            val version = activity.packageManager.getPackageInfo(activity.packageName, 0).versionName ?: ""
            return mapOf("available" to true, "granted" to granted, "enabled" to store.getBoolean("enabled", false),
                "token" to (store.getString("token", "") ?: ""), "installation_id" to id, "app_version" to version)
        }
    }

    class Request(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            prefs(activity).edit().putBoolean("requesting", true).apply()
            Handler(Looper.getMainLooper()).post {
                registerBallighhaPush(activity)
                if (!permitted(activity)) ActivityCompat.requestPermissions(activity, arrayOf(Manifest.permission.POST_NOTIFICATIONS), 8127)
                else refreshToken(activity)
            }
            return mapOf("requested" to true)
        }
    }

    class SetEnabled(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val enabled = parameters["enabled"] == true
            prefs(activity).edit().putBoolean("enabled", enabled).putBoolean("requesting", false).apply()
            FirebaseMessaging.getInstance().isAutoInitEnabled = enabled
            if (!enabled) NotificationManagerCompat.from(activity).cancelAll()
            return mapOf("enabled" to enabled)
        }
    }
}

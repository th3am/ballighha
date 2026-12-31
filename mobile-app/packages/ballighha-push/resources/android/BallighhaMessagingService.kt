package com.ballighha.push

import android.app.PendingIntent
import android.content.Intent
import android.net.Uri
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage

class BallighhaMessagingService : FirebaseMessagingService() {
    override fun onNewToken(token: String) {
        prefs(this).edit().putString("token", token).apply()
    }

    override fun onMessageReceived(message: RemoteMessage) {
        if (!prefs(this).getBoolean("enabled", false) || !permitted(this)) return
        val data = message.data
        val title = data["title"]?.take(120) ?: return
        val body = data["body"]?.take(1000) ?: return
        val campaign = data["campaign_id"] ?: message.messageId ?: return
        val update = data["kind"] == "update"
        if (update) {
            val current = packageManager.getPackageInfo(packageName, 0).versionName ?: "0.0.0"
            val remote = data["version"] ?: return
            val a = remote.split('.').map { it.toIntOrNull() ?: 0 }
            val b = current.split('.').map { it.toIntOrNull() ?: 0 }
            val order = (0..2).map { (a.getOrElse(it) { 0 }).compareTo(b.getOrElse(it) { 0 }) }.firstOrNull { it != 0 } ?: 0
            if (order <= 0) return
        }
        val store = prefs(this)
        // A retried server request must not alert the same installation twice.
        synchronized(BallighhaMessagingService::class.java) {
            val seen = store.getStringSet("seen", emptySet())!!.toMutableSet()
            if (seen.contains(campaign)) return
            if (seen.size >= 200) seen.clear()
            seen.add(campaign)
            store.edit().putStringSet("seen", seen).commit()
        }
        registerBallighhaPush(this)
        val launch = if (update) {
            val id = resources.getIdentifier("ballighha_server_origin", "string", packageName)
            Intent(Intent.ACTION_VIEW, Uri.parse(getString(id) + "/mobile-updates"))
        } else packageManager.getLaunchIntentForPackage(packageName) ?: return
        val pending = PendingIntent.getActivity(this, campaign.hashCode(), launch, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
        val notification = NotificationCompat.Builder(this, CHANNEL)
            .setSmallIcon(android.R.drawable.ic_dialog_info)
            .setContentTitle(title).setContentText(body).setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setContentIntent(pending).setAutoCancel(true).setOnlyAlertOnce(true).build()
        try { NotificationManagerCompat.from(this).notify(campaign, 1, notification) } catch (_: SecurityException) { }
    }
}

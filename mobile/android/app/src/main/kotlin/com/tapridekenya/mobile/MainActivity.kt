package com.tapridekenya.mobile

import android.nfc.NfcAdapter
import android.nfc.Tag
import android.nfc.tech.IsoDep
import android.os.Bundle
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.EventChannel
import io.flutter.plugin.common.MethodChannel

class MainActivity : FlutterActivity(), NfcAdapter.ReaderCallback {
    private val methodChannelName = "com.tapridekenya/nfc"
    private val eventChannelName = "com.tapridekenya/nfc_events"
    private var eventSink: EventChannel.EventSink? = null

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        EventChannel(flutterEngine.dartExecutor.binaryMessenger, eventChannelName)
            .setStreamHandler(object : EventChannel.StreamHandler {
                override fun onListen(arguments: Any?, sink: EventChannel.EventSink?) {
                    eventSink = sink
                }

                override fun onCancel(arguments: Any?) {
                    eventSink = null
                }
            })

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, methodChannelName)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "setHceToken" -> {
                        TapHceService.token = call.argument<String>("token")
                        result.success(true)
                    }
                    "startReaderMode" -> {
                        val adapter = NfcAdapter.getDefaultAdapter(this)
                        if (adapter == null || !adapter.isEnabled) {
                            result.error("NFC_UNAVAILABLE", "NFC is unavailable or disabled", null)
                        } else {
                            adapter.enableReaderMode(this, this, NfcAdapter.FLAG_READER_NFC_A or NfcAdapter.FLAG_READER_SKIP_NDEF_CHECK, null)
                            result.success(true)
                        }
                    }
                    "stopReaderMode" -> {
                        NfcAdapter.getDefaultAdapter(this)?.disableReaderMode(this)
                        result.success(true)
                    }
                    "nfcStatus" -> {
                        val adapter = NfcAdapter.getDefaultAdapter(this)
                        result.success(mapOf("present" to (adapter != null), "enabled" to (adapter?.isEnabled == true)))
                    }
                    else -> result.notImplemented()
                }
            }
    }

    override fun onTagDiscovered(tag: Tag?) {
        val isoDep = tag?.let(IsoDep::get) ?: return
        try {
            isoDep.timeout = 2000
            isoDep.connect()
            val selectAid = byteArrayOf(0x00, 0xA4.toByte(), 0x04, 0x00, 0x07,
                0xF0.toByte(), 0x01, 0x02, 0x03, 0x04, 0x05, 0x06)
            val selectResponse = isoDep.transceive(selectAid)
            if (!selectResponse.takeLast(2).contentEquals(byteArrayOf(0x90.toByte(), 0x00))) return

            val getToken = byteArrayOf(0x00, 0xCA.toByte(), 0x00, 0x00, 0x00)
            val tokenResponse = isoDep.transceive(getToken)
            if (tokenResponse.size < 2) return

            val tokenBytes = tokenResponse.copyOfRange(0, tokenResponse.size - 2)
            val token = String(tokenBytes, Charsets.UTF_8)
            runOnUiThread {
                eventSink?.success(mapOf("type" to "tag", "token" to token))
            }
        } catch (_: Exception) {
            runOnUiThread { eventSink?.success(mapOf("type" to "error", "message" to "NFC tag lost or unsupported")) }
        } finally {
            try { isoDep.close() } catch (_: Exception) {}
        }
    }

    override fun onDestroy() {
        NfcAdapter.getDefaultAdapter(this)?.disableReaderMode(this)
        super.onDestroy()
    }
}

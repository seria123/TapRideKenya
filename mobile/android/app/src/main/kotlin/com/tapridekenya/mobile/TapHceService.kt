package com.tapridekenya.mobile

import android.nfc.cardemulation.HostApduService
import android.os.Bundle

class TapHceService : HostApduService() {
    companion object {
        @Volatile
        var token: String? = null
        private val success = byteArrayOf(0x90.toByte(), 0x00)
        private val selectAid = byteArrayOf(
            0x00, 0xA4.toByte(), 0x04, 0x00, 0x07,
            0xF0.toByte(), 0x01, 0x02, 0x03, 0x04, 0x05, 0x06,
        )
        private val getToken = byteArrayOf(0x00, 0xCA.toByte(), 0x00, 0x00, 0x00)
    }

    override fun processCommandApdu(commandApdu: ByteArray, extras: Bundle?): ByteArray {
        if (commandApdu.size >= selectAid.size
            && commandApdu.copyOfRange(0, selectAid.size).contentEquals(selectAid)) {
            return success
        }

        if (commandApdu.contentEquals(getToken)) {
            val tapToken = token?.toByteArray(Charsets.UTF_8) ?: return byteArrayOf(0x6A, 0x82.toByte())
            return tapToken + success
        }

        return byteArrayOf(0x6D, 0x00)
    }

    override fun onDeactivated(reason: Int) {
        // The challenge remains server-controlled and expires after 60 seconds.
    }
}

package com.laundrysync.websocket;

import org.java_websocket.WebSocket;
import org.java_websocket.handshake.ClientHandshake;
import org.java_websocket.server.WebSocketServer;

import java.net.InetSocketAddress;

/**
 * Server realtime LaundrySync.
 * Application Tier terhubung ke /publish?token=... lalu mengirim nama event,
 * kemudian server meneruskannya ke semua client Swing.
 */
public class RealtimeServer extends WebSocketServer {
    private static final String TOKEN =
            System.getenv().getOrDefault("WS_TOKEN", "laundrysync-dev");

    public RealtimeServer(int port) {
        super(new InetSocketAddress(port));
        setReuseAddr(true);
    }

    @Override
    public void onOpen(WebSocket conn, ClientHandshake handshake) {
        boolean publisher = ("/publish?token=" + TOKEN).equals(handshake.getResourceDescriptor());
        conn.setAttachment(publisher);
        System.out.println((publisher ? "Publisher" : "Client") + " terhubung: " + conn.getRemoteSocketAddress());
    }

    @Override
    public void onMessage(WebSocket conn, String message) {
        // Hanya pesan dari Application Tier yang disiarkan.
        if (!Boolean.TRUE.equals(conn.<Boolean>getAttachment())) return;
        System.out.println("Event: " + message);
        broadcast(message);
    }

    @Override
    public void onClose(WebSocket conn, int code, String reason, boolean remote) {
        System.out.println("Koneksi ditutup: " + code);
    }

    @Override
    public void onError(WebSocket conn, Exception ex) {
        System.err.println("Kesalahan WebSocket: " + ex.getMessage());
    }

    @Override
    public void onStart() {
        System.out.println("WebSocket Server aktif di ws://localhost:" + getPort());
    }

    public static void main(String[] args) {
        int port = Integer.parseInt(System.getenv().getOrDefault("WS_PORT", "8081"));
        new RealtimeServer(port).start();
    }
}

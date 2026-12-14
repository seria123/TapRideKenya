import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:material_ui/material_ui.dart';

void main() => runApp(const TapRideApp());

class TapRideApp extends StatelessWidget {
  const TapRideApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'TapRide Kenya',
      theme: ThemeData(colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFF007A3D))),
      home: const AuthGate(),
    );
  }
}

class AuthGate extends StatefulWidget {
  const AuthGate({super.key});

  @override
  State<AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<AuthGate> {
  static const storage = FlutterSecureStorage();
  bool loading = true;
  String? token;
  Map<String, dynamic>? user;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    final savedToken = await storage.read(key: 'tapride_token');
    final savedUser = await storage.read(key: 'tapride_user');
    setState(() {
      token = savedToken;
      user = savedUser == null ? null : jsonDecode(savedUser) as Map<String, dynamic>;
      loading = false;
    });
  }

  Future<void> _saveSession(String newToken, Map<String, dynamic> newUser) async {
    await storage.write(key: 'tapride_token', value: newToken);
    await storage.write(key: 'tapride_user', value: jsonEncode(newUser));
    setState(() {
      token = newToken;
      user = newUser;
    });
  }

  Future<void> _logout() async {
    await storage.delete(key: 'tapride_token');
    await storage.delete(key: 'tapride_user');
    setState(() {
      token = null;
      user = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (token != null && user != null) {
      return HomePage(token: token!, user: user!, onLogout: _logout);
    }

    return AuthPage(onAuthenticated: _saveSession);
  }
}

class AuthPage extends StatefulWidget {
  const AuthPage({super.key, required this.onAuthenticated});

  final Future<void> Function(String token, Map<String, dynamic> user) onAuthenticated;

  @override
  State<AuthPage> createState() => _AuthPageState();
}

class _AuthPageState extends State<AuthPage> {
  final baseUrl = TextEditingController(text: 'http://192.168.100.129:8000/api');
  final name = TextEditingController();
  final email = TextEditingController();
  final phone = TextEditingController();
  final password = TextEditingController();
  final passwordConfirmation = TextEditingController();
  String role = 'passenger';
  bool registerMode = false;
  bool busy = false;
  String message = '';

  Future<Map<String, dynamic>> _request(String path, Map<String, dynamic> body) async {
    final response = await http.post(
      Uri.parse('${baseUrl.text}$path'),
      headers: const {'Accept': 'application/json', 'Content-Type': 'application/json'},
      body: jsonEncode(body),
    );

    final payload = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode >= 400) {
      throw payload['message']?.toString() ?? 'Authentication failed';
    }

    return payload;
  }

  Future<void> _submit() async {
    setState(() {
      busy = true;
      message = '';
    });

    try {
      final payload = registerMode
          ? await _request('/register', {
              'name': name.text.trim(),
              'email': email.text.trim(),
              'phone': phone.text.trim(),
              'role': role,
              'password': password.text,
              'password_confirmation': passwordConfirmation.text,
            })
          : await _request('/login', {
              'email': email.text.trim(),
              'password': password.text,
            });

      await widget.onAuthenticated(payload['token'] as String, payload['user'] as Map<String, dynamic>);
    } catch (error) {
      setState(() => message = error.toString());
    } finally {
      setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('TapRide Kenya')),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(registerMode ? 'Create account' : 'Sign in', style: Theme.of(context).textTheme.headlineMedium),
                const SizedBox(height: 16),
                TextField(controller: baseUrl, decoration: const InputDecoration(labelText: 'API base URL')),
                if (registerMode) ...[
                  const SizedBox(height: 12),
                  TextField(controller: name, decoration: const InputDecoration(labelText: 'Full name')),
                  const SizedBox(height: 12),
                  TextField(controller: phone, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'M-Pesa phone')),
                  const SizedBox(height: 12),
                  SegmentedButton<String>(
                    segments: const [
                      ButtonSegment(value: 'passenger', label: Text('Passenger')),
                      ButtonSegment(value: 'conductor', label: Text('Conductor')),
                    ],
                    selected: {role},
                    onSelectionChanged: (values) => setState(() => role = values.first),
                  ),
                ],
                const SizedBox(height: 12),
                TextField(controller: email, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email')),
                const SizedBox(height: 12),
                TextField(controller: password, obscureText: true, decoration: const InputDecoration(labelText: 'Password')),
                if (registerMode) ...[
                  const SizedBox(height: 12),
                  TextField(controller: passwordConfirmation, obscureText: true, decoration: const InputDecoration(labelText: 'Confirm password')),
                ],
                if (message.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Text(message, style: const TextStyle(color: Colors.red)),
                ],
                const SizedBox(height: 16),
                FilledButton(onPressed: busy ? null : _submit, child: Text(registerMode ? 'Register' : 'Sign in')),
                TextButton(
                  onPressed: busy ? null : () => setState(() => registerMode = !registerMode),
                  child: Text(registerMode ? 'Already have an account? Sign in' : 'Create an account'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class HomePage extends StatefulWidget {
  const HomePage({super.key, required this.token, required this.user, required this.onLogout});

  final String token;
  final Map<String, dynamic> user;
  final Future<void> Function() onLogout;

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  static const nfc = MethodChannel('com.tapridekenya/nfc');
  static const nfcEvents = EventChannel('com.tapridekenya/nfc_events');

  final baseUrl = TextEditingController(text: 'http://192.168.100.129:8000/api');
  final tripId = TextEditingController(text: '1');
  final phone = TextEditingController();
  String result = 'TapRide NFC prototype ready';
  String? challengeId;

  Future<Map<String, dynamic>> _api(String path, {Map<String, dynamic>? body}) async {
    final response = await http.post(
      Uri.parse('${baseUrl.text}$path'),
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer ${widget.token}',
        if (body != null) 'Content-Type': 'application/json',
      },
      body: body == null ? null : jsonEncode(body),
    );
    final payload = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode >= 400) {
      throw payload['message']?.toString() ?? 'Request failed';
    }
    return payload;
  }

  Future<void> issuePassengerChallenge() async {
    try {
      final payload = await _api('/tap/issue', body: {'trip_id': int.parse(tripId.text)});
      challengeId = payload['challenge_id'] as String;
      await nfc.invokeMethod('setHceToken', {'token': payload['tap_token']});
      setState(() => result = 'Challenge ready. Hold phone near conductor phone.');
    } catch (error) {
      setState(() => result = error.toString());
    }
  }

  Future<void> startConductorReader() async {
    try {
      await nfc.invokeMethod('startReaderMode');
      setState(() => result = 'Reader active. Tap passenger phone.');
      nfcEvents.receiveBroadcastStream().listen((event) async {
        if (event is Map && event['type'] == 'tag') {
          try {
            final payload = await _api('/tap/consume', body: {
              'tap_token': event['token'],
              'trip_id': int.parse(tripId.text),
            });
            challengeId = payload['challenge_id'] as String;
            setState(() => result = 'Tap accepted: passenger ${payload['passenger_id']}');
          } catch (error) {
            setState(() => result = error.toString());
          }
        }
      });
    } catch (error) {
      setState(() => result = error.toString());
    }
  }

  Future<void> initiatePayment() async {
    if (challengeId == null) {
      setState(() => result = 'Consume or issue a tap challenge first');
      return;
    }

    try {
      final payload = await _api('/payments', body: {
        'challenge_id': challengeId,
        'trip_id': int.parse(tripId.text),
        'phone': phone.text.trim().isEmpty ? widget.user['phone'] : phone.text.trim(),
      });
      setState(() => result = 'Payment intent created: ${payload['reference']} (${payload['status']})');
    } catch (error) {
      setState(() => result = error.toString());
    }
  }

  @override
  Widget build(BuildContext context) {
    final role = widget.user['role'] as String;

    return Scaffold(
      appBar: AppBar(
        title: const Text('TapRide Kenya'),
        actions: [IconButton(onPressed: widget.onLogout, icon: const Icon(Icons.logout))],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text('Hello, ${widget.user['name']} (${role.toUpperCase()})'),
          const SizedBox(height: 12),
          TextField(controller: baseUrl, decoration: const InputDecoration(labelText: 'API base URL')),
          TextField(controller: tripId, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Trip ID')),
          if (role == 'passenger')
            TextField(controller: phone, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'M-Pesa phone')),
          const SizedBox(height: 16),
          if (role == 'passenger')
            FilledButton(onPressed: issuePassengerChallenge, child: const Text('Issue Tap Challenge')),
          if (role == 'conductor')
            FilledButton(onPressed: startConductorReader, child: const Text('Start NFC Reader')),
          if (role == 'passenger') ...[
            const SizedBox(height: 12),
            OutlinedButton(onPressed: initiatePayment, child: const Text('Create Mock/Live Payment Intent')),
          ],
          const SizedBox(height: 20),
          Card(child: Padding(padding: const EdgeInsets.all(16), child: Text(result))),
        ],
      ),
    );
  }
}

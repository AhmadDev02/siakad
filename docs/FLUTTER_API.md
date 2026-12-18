# Panduan REST API SIAKAD untuk Aplikasi Mobile Flutter

Semua endpoint API berada di bawah awalan `/api/v1`, mengembalikan JSON standar dengan header `Authorization: Bearer <token>` untuk endpoint terautentikasi.

## Format Respons Standar

Sukses:
```json
{
  "success": true,
  "message": "OK",
  "data": {}
}
```

Error:
```json
{
  "success": false,
  "message": "Keterangan error"
}
```

## Daftar Endpoint

### Autentikasi
- `POST /api/v1/auth/register` : Body `{ "full_name", "email", "password", "nim_nidn" }`
- `POST /api/v1/auth/login` : Body `{ "email", "password" }` (bisa dipakai User Umum, Admin Biro, maupun Super Admin)
- `GET /api/v1/auth/me` : Header `Authorization: Bearer <token>`

### Portal Peserta (View & Enroll)
- `GET /api/v1/health`
- `GET /api/v1/dashboard` : Ringkasan `bureaus`, `classes`, `schedules`, `materials`, `zoom_meetings`, serta `enrolled_class_ids` (jika pakai Bearer token)
- `GET /api/v1/bureaus`
- `GET /api/v1/classes?bureau_id=1`
- `GET /api/v1/classes/{id}`
- `POST /api/v1/classes/{id}/enroll` : Butuh Bearer token
- `GET /api/v1/schedules?bureau_id=1&day=Senin`
- `GET /api/v1/materials?class_id=1`
- `GET /api/v1/lecturers?bureau_id=1`
- `GET /api/v1/zoom/meetings?bureau_id=1`

### Admin Mobile API (RBAC + Bureau Scope + Audit Log)
- `GET /api/v1/admin/classes`, `POST /api/v1/admin/classes`, `PUT /api/v1/admin/classes/{id}`, `DELETE /api/v1/admin/classes/{id}`
- `GET /api/v1/admin/schedules`, `POST /api/v1/admin/schedules`, `DELETE /api/v1/admin/schedules/{id}`
- `GET /api/v1/admin/materials`, `POST /api/v1/admin/materials`, `DELETE /api/v1/admin/materials/{id}`
- `POST /api/v1/admin/zoom/meetings`
- `GET /api/v1/admin/logs`
- `GET /api/v1/admin/permissions` (Super Admin)
- `PATCH /api/v1/admin/permissions/{id}` (Super Admin)

## Contoh Integrasi di Flutter (`http` package)

```dart
import 'dart:convert';
import 'package:http/http.dart' as http;

class SiakadApiService {
  final String baseUrl;
  String? _token;

  SiakadApiService({required this.baseUrl});

  Map<String, String> get _headers => {
        'Content-Type': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      };

  Future<Map<String, dynamic>> login(String email, String password) async {
    final res = await http.post(
      Uri.parse('$baseUrl/api/v1/auth/login'),
      headers: _headers,
      body: jsonEncode({'email': email, 'password': password}),
    );
    final body = jsonDecode(res.body) as Map<String, dynamic>;
    if (res.statusCode == 200 && body['success'] == true) {
      _token = body['data']['token'] as String?;
    }
    return body;
  }

  Future<Map<String, dynamic>> fetchDashboard() async {
    final res = await http.get(
      Uri.parse('$baseUrl/api/v1/dashboard'),
      headers: _headers,
    );
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> fetchSchedules({String? day}) async {
    final uri = Uri.parse('$baseUrl/api/v1/schedules').replace(
      queryParameters: day != null ? {'day': day} : null,
    );
    final res = await http.get(uri, headers: _headers);
    return jsonDecode(res.body) as Map<String, dynamic>;
  }
}
```

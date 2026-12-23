import 'dart:convert';
import 'package:crypto/crypto.dart';

String generateTenDigitId(String email) {
  // 1. Normalize
  String cleanEmail = email.trim().toLowerCase();

  // 2. Generate SHA-256 Hash
  var bytes = utf8.encode(cleanEmail);
  var digest = sha256.convert(bytes);

  // 3. Convert a portion of the hash to a large integer
  // We take the first 8 bytes (64 bits) to ensure a large enough spread
  BigInt bigInt = BigInt.parse(digest.toString().substring(0, 15), radix: 16);

  // 4. Force it to be 10 digits
  // Using modulo 10,000,000,000 ensures it stays within 0 to 9,999,999,999
  BigInt tenDigitValue = bigInt % BigInt.from(10000000000);

  // Pad with leading zeros if it's less than 10 digits
  return tenDigitValue.toString().padLeft(10, '0');
}

// void main() {
//   String email1 = "ini.junayed@gmail.com";
//   String email2 = "ini.junayed1@gmail.com"; // Different casing and space

//   print(generateTenDigitId(email1)); // Output: e.g., 4829301124
//   print(generateTenDigitId(email2)); // Output: Same as above: 4829301124
// }

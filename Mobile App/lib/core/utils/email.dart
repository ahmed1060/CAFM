/// One rule for every form that asks for an email. The ending may be any length (.technology).
bool isValidEmail(String email) => RegExp(r'^[\w.+-]+@([\w-]+\.)+[\w-]{2,}$').hasMatch(email);

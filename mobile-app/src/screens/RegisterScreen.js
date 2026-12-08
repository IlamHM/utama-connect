import React, { useState, useRef, useEffect } from 'react';
import { ActivityIndicator, Text, TextInput, TouchableOpacity, Image, StyleSheet, ScrollView } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import Toast from 'react-native-toast-message';
import { apiFetch } from '../utils/api';

const RegisterScreen = ({ navigation }) => {
  const [email, setEmail] = useState('');
  const [name, setName] = useState('');
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});
  const submittingRef = useRef(false);

  const nav = useNavigation();

  useEffect(() => {
    nav.setOptions({ headerShown: false });
  }, [nav]);

  const updateField = (setter, field) => (value) => {
    setter(value);
    setFieldErrors((current) => {
      if (!current[field]) { return current; }
      const next = { ...current };
      delete next[field];
      return next;
    });
  };

  const handleRegister = async () => {
    // Ref mencegah double-submit sebelum state submitting ter-apply
    if (submittingRef.current) { return; }

    if (!email.trim() || !username.trim() || !name.trim() || !password || !confirmPassword) {
      Toast.show({ type: 'error', text1: 'Registration failed', text2: 'All fields are required' });
      return;
    }

    if (password !== confirmPassword) {
      setFieldErrors({ password: ['Passwords do not match'] });
      Toast.show({ type: 'error', text1: 'Registration failed', text2: 'Passwords do not match' });
      return;
    }

    submittingRef.current = true;
    setSubmitting(true);
    setFieldErrors({});

    try {
      const { ok, data } = await apiFetch('/api/register', {
        method: 'POST',
        body: {
          email: email.trim(),
          username: username.trim(),
          name: name.trim(),
          password,
          password_confirmation: confirmPassword,
        },
      });

      if (ok) {
        Toast.show({ type: 'success', text1: 'Registration successful', text2: 'Please wait for admin approval before logging in.' });
        navigation.navigate('Login');
        return;
      }

      const errors = data?.errors && typeof data.errors === 'object' ? data.errors : {};
      setFieldErrors(errors);
      const firstValidationError = Object.values(errors).flat().find(Boolean);
      Toast.show({
        type: 'error',
        text1: 'Registration failed',
        text2: firstValidationError || data?.message || 'Please check your details and try again.',
      });
    } catch (error) {
      console.error('Registration Error:', error);
      Toast.show({
        type: 'error',
        text1: 'Registration failed',
        text2: 'Could not reach the server. Check your connection and try again.',
      });
    } finally {
      submittingRef.current = false;
      setSubmitting(false);
    }
  };

  const renderFieldError = (field) => fieldErrors[field]?.[0]
    ? <Text style={styles.fieldError}>{fieldErrors[field][0]}</Text>
    : null;

  return (
    <ScrollView contentContainerStyle={styles.container}>
      <Image source={require('../assets/images/logo_1.png')} style={styles.logo} />
      <Image source={require('../assets/images/undraw_ilustration_2.png')} style={styles.illustration} />
      <Text style={styles.title}>Connect With Students</Text>
      <Text style={styles.subtitle}>Join now for exclusive university updates!</Text>
      <TextInput style={styles.input} placeholder="Username" value={username} onChangeText={updateField(setUsername, 'username')} autoCapitalize="none" />
      {renderFieldError('username')}
      <TextInput style={styles.input} placeholder="Email University" value={email} onChangeText={updateField(setEmail, 'email')} autoCapitalize="none" keyboardType="email-address" />
      {renderFieldError('email')}
      <TextInput style={styles.input} placeholder="Fullname" value={name} onChangeText={updateField(setName, 'name')} />
      {renderFieldError('name')}
      <TextInput style={styles.input} placeholder="Password" secureTextEntry value={password} onChangeText={updateField(setPassword, 'password')} />
      {renderFieldError('password')}
      <TextInput style={styles.input} placeholder="Confirm Password" secureTextEntry value={confirmPassword} onChangeText={updateField(setConfirmPassword, 'password_confirmation')} />
      <TouchableOpacity
        style={[styles.button, submitting && styles.buttonDisabled]}
        onPress={handleRegister}
        disabled={submitting}
        accessibilityRole="button"
        accessibilityState={{ disabled: submitting, busy: submitting }}
      >
        {submitting
          ? <ActivityIndicator color="white" testID="register-loading" />
          : <Text style={styles.buttonText}>Join</Text>}
      </TouchableOpacity>
      <Text style={styles.loginText} onPress={() => navigation.navigate('Login')}>
        Go back to Login
      </Text>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { alignItems: 'center', padding: 20 },
  logo: { width: 150, height: 50, resizeMode: 'contain', marginBottom: 10 },
  illustration: { width: '100%', height: 150, resizeMode: 'contain', marginBottom: 10 },
  title: { fontSize: 22, fontWeight: 'bold', color: '#0A244D', marginBottom: 5 },
  subtitle: { fontSize: 14, color: '#F5A623', marginBottom: 15, textAlign: 'center' },
  input: {
    width: '90%',
    height: 50,
    backgroundColor: '#F8F8F8',
    borderRadius: 25,
    paddingHorizontal: 15,
    fontSize: 16,
    marginBottom: 10,
    // iOS shadow
    shadowColor: '#000000',
    shadowOffset: { width: 2, height: 3 },
    shadowOpacity: 0.3,
    shadowRadius: 4,
    // Android shadow
    elevation: 6,
  },
  button: {
    backgroundColor: '#0A244D',
    width: '90%',
    height: 50,
    borderRadius: 25,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 10,
  },
  buttonDisabled: { opacity: 0.65 },
  buttonText: { color: 'white', fontSize: 18, fontWeight: 'bold' },
  fieldError: {
    width: '90%',
    color: '#B42318',
    fontSize: 13,
    marginTop: -6,
    marginBottom: 10,
    paddingHorizontal: 15,
  },
  loginText: {
    textAlign: 'center',
    marginTop: 15,
    color: '#000',
    fontSize: 14,
  },
});

export default RegisterScreen;

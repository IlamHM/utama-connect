import { useNavigation } from '@react-navigation/native';
import React, { useContext } from 'react';
import { View, Text, TextInput, TouchableOpacity, StyleSheet, Image, StatusBar } from 'react-native';
import { AuthContext } from '../AuthProvider';
import Toast from 'react-native-toast-message';
import colors from '../theme/colors';
import { apiFetch } from '../utils/api';

const LoginScreen = ({ navigation }) => {
  const [loginValue, setLoginValue] = React.useState('');
  const [password, setPassword] = React.useState('');
  const { login } = useContext(AuthContext);
  const nav = useNavigation();

  React.useEffect(() => {
    nav.setOptions({ headerShown: false });
  }, [nav]);

  const handleLogin = async () => {
    try {
      const { ok, data } = await apiFetch('/api/login', {
        method: 'POST',
        body: {
          login: loginValue,
          password: password,
        },
      });
      if (ok) {
        login(data.token);
      } else {
        Toast.show({
          type: 'error',
          text1: 'Login failed',
          text2: data?.message || 'Please check your username and password',
        });
      }
    } catch (error) {
      console.error('Login Error:', error);
      Toast.show({
        type: 'error',
        text1: 'Login failed',
        text2: 'Could not reach the server',
      });
    }
  };

  return (
    <View style={styles.container}>
      <StatusBar backgroundColor={colors.navy} barStyle="light-content" />
      <View style={styles.header}>
        <Image
          source={require('../assets/images/logo_1.png')}
          style={styles.logo}
          resizeMode="contain"
        />
      </View>
      <View style={styles.formContainer}>
        <Text style={styles.label}>Username</Text>
        <TextInput
          style={styles.input}
          value={loginValue}
          onChangeText={setLoginValue}
          autoCapitalize="none"
        />
        <Text style={[styles.label, styles.labelSpaced]}>Password</Text>
        <TextInput
          style={styles.input}
          secureTextEntry
          value={password}
          onChangeText={setPassword}
          autoCapitalize="none"
        />
        <TouchableOpacity style={styles.loginButton} onPress={handleLogin}>
          <Text style={styles.loginButtonText}>Login</Text>
        </TouchableOpacity>
        <Text style={styles.registerText} onPress={() => navigation.navigate('Register')}>
          Register for new account
        </Text>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.screen,
  },
  header: {
    backgroundColor: colors.navy,
    paddingTop: 32,
    paddingBottom: 32,
    alignItems: 'center',
    justifyContent: 'center',
  },
  logo: {
    width: 240,
    height: 48,
  },
  formContainer: {
    width: '82%',
    alignSelf: 'center',
    marginTop: 56,
  },
  label: {
    fontSize: 20,
    fontWeight: 'bold',
    marginBottom: 10,
    color: colors.navy,
  },
  labelSpaced: {
    marginTop: 24,
  },
  input: {
    height: 60,
    backgroundColor: colors.white,
    borderRadius: 24,
    borderWidth: 1,
    borderColor: colors.navy,
    paddingHorizontal: 20,
    fontSize: 16,
    color: colors.navy,
  },
  loginButton: {
    backgroundColor: colors.navy,
    borderRadius: 30,
    paddingVertical: 16,
    alignItems: 'center',
    marginTop: 48,
  },
  loginButtonText: {
    color: colors.white,
    fontSize: 20,
    fontWeight: 'bold',
  },
  registerText: {
    textAlign: 'center',
    marginTop: 24,
    color: colors.navy,
    fontSize: 16,
    fontWeight: 'bold',
  },
});

export default LoginScreen;

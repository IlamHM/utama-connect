import React, { useContext } from 'react';
import { ActivityIndicator, View } from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createStackNavigator } from '@react-navigation/stack';
import LoginScreen from './screens/LoginScreen';
import RegisterScreen from './screens/RegisterScreen';
import MainAppNavigator from './navigation/MainAppNavigator';
import Toast from 'react-native-toast-message';
import { AuthProvider, AuthContext } from './AuthProvider';

const Stack = createStackNavigator();

// Token di AuthContext = satu-satunya sumber sesi; login/logout menukar navigator di sini.
const RootNavigator = () => {
  const { token, restoring } = useContext(AuthContext);

  // Tunggu restore sesi (AsyncStorage) selesai; kalau tidak, Login screen flash sekejap
  if (restoring) {
    return (
      <View style={{ flex: 1, justifyContent: 'center', alignItems: 'center' }}>
        <ActivityIndicator size="large" color="#0A244D" />
      </View>
    );
  }

  return (
    <NavigationContainer>
      <Stack.Navigator>
        {!token ? (
          <>
            <Stack.Screen name="Login" component={LoginScreen} />
            <Stack.Screen name="Register" component={RegisterScreen} />
          </>
        ) : (
          <Stack.Screen
            name="MainApp"
            component={MainAppNavigator}
            options={{ headerShown: false }}
          />
        )}
      </Stack.Navigator>
    </NavigationContainer>
  );
};

const App = () => {
  return (
    <AuthProvider>
      <RootNavigator />
      <Toast />
    </AuthProvider>
  );
};

export default App;
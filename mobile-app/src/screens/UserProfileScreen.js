import React from 'react';
import { createStackNavigator } from '@react-navigation/stack';
import UserProfile from '../components/UserProfile';
import EditProfile from '../components/EditProfile';

const Stack = createStackNavigator();

const UserProfileScreen = () => {
  return (
    <Stack.Navigator initialRouteName="UserProfile">
      <Stack.Screen 
        name="UserProfile" 
        component={UserProfile} 
        screenOptions={{ headerShown: false }}
      />
      
      <Stack.Screen 
        name="EditProfile" 
        component={EditProfile} 
        screenOptions={{ 
          headerShown: false,
          cardStyleInterpolator: ({ current, layouts }) => {
            return {
              cardStyle: {
                transform: [
                  {
                    translateY: current.progress.interpolate({
                      inputRange: [0, 1],
                      outputRange: [layouts.screen.height, 0],
                    }),
                  },
                ],
              },
            };
          },
        }}
      />
    </Stack.Navigator>
  );
};

export default UserProfileScreen;
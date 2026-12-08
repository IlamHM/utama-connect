import React from 'react';
import { createStackNavigator } from '@react-navigation/stack';
import BottomTabNavigator from './BottomTabNavigator';
import CommunityTopicsScreen from '../screens/CommunityTopicsScreen';
import ForumPostsScreen from '../screens/ForumPostsScreen';
import ProfileDetailScreen from '../screens/ProfileDetailScreen';
import EditPostScreen from '../screens/EditPostScreen';

const Stack = createStackNavigator();

const MainAppNavigator = () => {
  return (
    <Stack.Navigator>
      <Stack.Screen
        name="HomeTabs"
        component={BottomTabNavigator}
        options={{ headerShown: false }}
      />
      <Stack.Screen name="ProfileDetail" component={ProfileDetailScreen} options={{ headerShown: false }} />
      <Stack.Screen
        name="EditPost"
        component={EditPostScreen}
        options={({ route }) => ({
          headerShown: false,
          title: route.params?.contentType === 'forums' ? 'Edit Diskusi' : 'Edit Feed',
        })}
      />
      <Stack.Screen
        name="Communities"
        component={CommunityTopicsScreen}
        options={{ title: 'Komunitas Saya' }}
      />
      <Stack.Screen
        name="ForumPosts"
        component={ForumPostsScreen}
        options={({ route }) => ({ title: route.params?.title || 'Diskusi' })}
      />
    </Stack.Navigator>
  );
};

export default MainAppNavigator;
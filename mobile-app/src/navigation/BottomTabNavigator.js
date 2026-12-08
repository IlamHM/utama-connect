import React, { useContext, useEffect, useState } from 'react';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import Icon from 'react-native-vector-icons/Ionicons';
import { Image } from 'react-native';
import ForumScreen from '../screens/ForumScreen';
import AddContentScreen from '../screens/AddContentScreen';
import UniversityInfoScreen from '../screens/UniversityInfoScreen';
import UserProfileScreen from '../screens/UserProfileScreen';
import FeedScreen from '../screens/FeedScreen';
import { AuthContext, ROLE_USER } from '../AuthProvider';
import { apiFetch } from '../utils/api';
import { resolveMediaUrl } from '../utils/media';

const Tab = createBottomTabNavigator();

const buildImageUri = (uri) => {
  return resolveMediaUrl(uri);
};

const getTabIcon = (route, focused, profilePicture) => {
  if (route.name === 'User Profile') {
    const uri = buildImageUri(profilePicture);
    if (uri) {
      return <Image source={{ uri }} style={{ width: 28, height: 28, borderRadius: 14, resizeMode: 'cover' }} />;
    }

    const iconName = focused ? 'person' : 'person-outline';
    return <Icon name={iconName} size={24} color={focused ? 'blue' : 'gray'} />;
  }

  const iconNames = {
    Feeds: focused ? 'home' : 'home-outline',
    Forum: focused ? 'people' : 'people-outline',
    'Add Content': focused ? 'add-circle' : 'add-circle-outline',
    'University Info': focused ? 'school' : 'school-outline',
  };

  return <Icon name={iconNames[route.name]} size={24} color={focused ? 'blue' : 'gray'} />;
};

const BottomTabNavigator = () => {
  const { token, profilePicture, setProfilePictureUrl, rolesId, setUserRole, setCurrentUserId } = useContext(AuthContext);

  useEffect(() => {
    if (!token) {
      setProfilePictureUrl(null);
      setUserRole(null);
      setCurrentUserId(null);
      return;
    }

    const fetchProfile = async () => {
      try {
        const { ok, data } = await apiFetch('/api/user/profile', { token });
        if (ok && data?.success) {
          setProfilePictureUrl(data.data?.profile?.profile_picture || null);
          setUserRole(data.data?.roles_id);
          setCurrentUserId(data.data?.id);
        }
      } catch (err) {
        console.error('Failed to load profile avatar for tab:', err);
      }
    };

    fetchProfile();
  }, [token, setProfilePictureUrl, setUserRole, setCurrentUserId]);

  // Sembunyikan Forum sampai role diketahui agar user biasa tidak melihatnya sekejap
  const canSeeForum = rolesId !== null && rolesId !== ROLE_USER;

  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        tabBarIcon: ({ focused }) => getTabIcon(route, focused, profilePicture),
        tabBarActiveTintColor: 'blue',
        tabBarInactiveTintColor: 'gray',
        tabBarShowLabel: true,
        headerShown: false,
      })}
    >
      <Tab.Screen name="Feeds" component={FeedScreen} />
      {canSeeForum && <Tab.Screen name="Forum" component={ForumScreen} />}
      <Tab.Screen name="Add Content" component={AddContentScreen} />
      <Tab.Screen name="University Info" component={UniversityInfoScreen} />
      <Tab.Screen name="User Profile" component={UserProfileScreen} />
    </Tab.Navigator>
  );
};

export default BottomTabNavigator;
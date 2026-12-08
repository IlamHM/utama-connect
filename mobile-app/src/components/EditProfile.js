import React, { useContext, useEffect, useState } from 'react';
import { View, Text, StyleSheet, TextInput, TouchableOpacity, Image, SafeAreaView, ActivityIndicator, ScrollView, KeyboardAvoidingView, Platform, Alert } from 'react-native';
import { launchCamera, launchImageLibrary } from 'react-native-image-picker';
import { request, PERMISSIONS, RESULTS } from 'react-native-permissions';
import { useNavigation, useRoute } from '@react-navigation/native';
import { AuthContext } from '../AuthProvider';
import Toast from 'react-native-toast-message';
import { apiFetch, API_BASE_URL } from '../utils/api';

const EditProfile = () => {
  const navigation = useNavigation();
  const route = useRoute();
  const { token, setProfilePictureUrl } = useContext(AuthContext);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [bio, setBio] = useState('');
  const [major, setMajor] = useState('');
  const [profilePicture, setProfilePicture] = useState('');
  const [profileImageAsset, setProfileImageAsset] = useState(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    navigation.setOptions({ headerShown: false });
  }, [navigation]);

  useEffect(() => {
    if (token) {
      fetchProfileData();
    }
  }, [token]);

  const fetchProfileData = async () => {
    try {
      const { ok, data } = await apiFetch('/api/user/profile', { token });
      if (ok && data?.success) {
        const user = data.data;
        setName(user.name || '');
        setEmail(user.email || '');
        setBio(user.profile?.bio || '');
        setMajor(user.profile?.major || '');
        setProfilePicture(user.profile?.profile_picture || '');
      }
    } catch (error) {
      console.error('Error fetching profile data:', error);
      Toast.show({ type: 'error', text1: 'Could not load profile data' });
    } finally {
      setLoading(false);
    }
  };

  const onPickImage = () => {
    Alert.alert('Choose photo', 'Select source', [
      { text: 'Take Photo', onPress: () => openCamera() },
      { text: 'Choose from Library', onPress: () => openLibrary() },
      { text: 'Cancel', style: 'cancel' },
    ]);
  };

  const openLibrary = async () => {
    try {
      if (Platform.OS === 'android') {
        const perm = PERMISSIONS.ANDROID.READ_EXTERNAL_STORAGE;
        const res = await request(perm);
        if (res !== RESULTS.GRANTED) return Toast.show({ type: 'error', text1: 'Permission denied' });
      }

      const result = await launchImageLibrary({ mediaType: 'photo', selectionLimit: 1 });
      if (result.didCancel) return;
      if (result.assets && result.assets.length > 0) {
        const asset = result.assets[0];
        setProfilePicture(asset.uri);
        setProfileImageAsset(asset);
      }
    } catch (e) {
      console.error('Image library error', e);
      Toast.show({ type: 'error', text1: 'Could not pick image' });
    }
  };

  const openCamera = async () => {
    try {
      if (Platform.OS === 'android') {
        const res = await request(PERMISSIONS.ANDROID.CAMERA);
        if (res !== RESULTS.GRANTED) return Toast.show({ type: 'error', text1: 'Camera permission denied' });
      }

      const result = await launchCamera({ mediaType: 'photo' });
      if (result.didCancel) return;
      if (result.assets && result.assets.length > 0) {
        const asset = result.assets[0];
        setProfilePicture(asset.uri);
        setProfileImageAsset(asset);
      }
    } catch (e) {
      console.error('Camera error', e);
      Toast.show({ type: 'error', text1: 'Could not open camera' });
    }
  };

  const handleSave = async () => {
    setSaving(true);
    try {
      let result;
      if (profileImageAsset) {
        const formData = new FormData();
        formData.append('name', name);
        formData.append('email', email);
        formData.append('bio', bio);
        formData.append('major', major);
        // Method override: PHP doesn't reliably parse multipart PUT
        formData.append('_method', 'PUT');
        formData.append('profile_picture', {
          uri: profileImageAsset.uri,
          name: profileImageAsset.fileName || 'profile.jpg',
          type: profileImageAsset.type || 'image/jpeg',
        });

        // Raw fetch here: apiFetch forces JSON content-type, not multipart
        const response = await fetch(`${API_BASE_URL}/api/user/profile`, {
          method: 'POST',
          headers: {
            Authorization: `Bearer ${token}`,
            // Don't set Content-Type: fetch must set the multipart boundary itself
          },
          body: formData,
        });
        const text = await response.text();
        result = { ok: response.ok, data: text ? JSON.parse(text) : null };
      } else {
        result = await apiFetch('/api/user/profile', {
          token,
          method: 'PUT',
          body: { name, email, bio, major, profile_picture: profilePicture },
        });
      }
      const { ok, data } = result;
      if (ok && data?.success) {
        Toast.show({ type: 'success', text1: 'Profile updated' });
        const updatedPicture = data.data?.profile?.profile_picture || data.data?.profile_picture || profilePicture;
        if (updatedPicture && setProfilePictureUrl) {
          setProfilePictureUrl(updatedPicture);
        }
        if (route.params?.onSave) {
          route.params.onSave();
        }
        setProfileImageAsset(null);
        navigation.goBack();
      } else {
        const message = data?.message || (data?.errors ? Object.values(data.errors).flat().join(', ') : 'Please try again');
        Toast.show({ type: 'error', text1: 'Update failed', text2: message });
      }
    } catch (error) {
      console.error('Save profile error:', error);
      Toast.show({ type: 'error', text1: 'Save failed' });
    } finally {
      setSaving(false);
    }
  };

  return (
    <SafeAreaView style={styles.safeArea}>
      <View style={styles.topHeader}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerSide}>
          <Text style={styles.backButtonText} numberOfLines={1}>✕ Cancel</Text>
        </TouchableOpacity>
        <Text style={styles.screenTitle} numberOfLines={1}>Edit Profile</Text>
        <View style={[styles.headerSide, styles.headerSideRight]}>
          <TouchableOpacity onPress={handleSave} style={styles.saveButton} disabled={saving || loading}>
            {saving ? (
              <ActivityIndicator size="small" color="#FFF" />
            ) : (
              <Text style={styles.saveButtonText}>Save</Text>
            )}
          </TouchableOpacity>
        </View>
      </View>

      {loading ? (
        <View style={styles.loadingContainer}>
          <ActivityIndicator size="large" color="#0F0E17" />
        </View>
      ) : (
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
      <ScrollView contentContainerStyle={styles.container} keyboardShouldPersistTaps="handled">
        <View style={styles.avatarSection}>
          <Image 
            source={{ uri: profilePicture || 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?q=80&w=200&auto=format&fit=crop' }} 
            style={styles.avatar} 
          />
          <TouchableOpacity onPress={onPickImage}>
            <Text style={styles.changePhotoText}>Change Profile Photo</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.formGroup}>
          <Text style={styles.label}>Name</Text>
          <TextInput 
            style={styles.input} 
            value={name} 
            onChangeText={setName}
            placeholder="Enter name"
            placeholderTextColor="#888"
          />
        </View>

        <View style={styles.formGroup}>
          <Text style={styles.label}>Email</Text>
          <TextInput 
            style={styles.input} 
            value={email} 
            onChangeText={setEmail}
            placeholder="Enter email"
            placeholderTextColor="#888"
            keyboardType="email-address"
            autoCapitalize="none"
          />
        </View>

        <View style={styles.formGroup}>
          <Text style={styles.label}>Major</Text>
          <TextInput 
            style={styles.input} 
            value={major} 
            onChangeText={setMajor}
            placeholder="Enter major"
            placeholderTextColor="#888"
          />
        </View>

        <View style={styles.formGroup}>
          <Text style={styles.label}>Bio</Text>
          <TextInput 
            style={[styles.input, styles.textArea]} 
            value={bio} 
            onChangeText={setBio}
            placeholder="Write something about yourself..."
            placeholderTextColor="#888"
            multiline
            numberOfLines={3}
          />
        </View>

        <View style={styles.formGroup}>
          <Text style={styles.label}>Profile Photo URL</Text>
          <TextInput 
            style={styles.input} 
            value={profilePicture} 
            onChangeText={setProfilePicture}
            placeholder="Paste image URL"
            placeholderTextColor="#888"
            autoCapitalize="none"
          />
        </View>
      </ScrollView>
      </KeyboardAvoidingView>
      )}
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: '#D9D9D9',
  },
  flex: {
    flex: 1,
  },
  loadingContainer: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  topHeader: {
    flexDirection: 'row',
    minHeight: 60,
    alignItems: 'center',
    paddingHorizontal: 20,
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: '#C4C4C4',
  },
  headerSide: {
    flex: 1,
  },
  headerSideRight: {
    alignItems: 'flex-end',
  },
  backButtonText: {
    fontSize: 15,
    color: '#444',
  },
  screenTitle: {
    flex: 1,
    textAlign: 'center',
    fontSize: 18,
    fontWeight: 'bold',
    color: '#000',
  },
  saveButton: {
    backgroundColor: '#0F0E17',
    paddingVertical: 6,
    paddingHorizontal: 16,
    borderRadius: 15,
    minWidth: 64,
    alignItems: 'center',
    justifyContent: 'center',
  },
  saveButtonText: {
    color: '#FFF',
    fontWeight: 'bold',
    fontSize: 14,
  },
  container: {
    flexGrow: 1,
    paddingHorizontal: 24,
    paddingTop: 30,
    paddingBottom: 40,
  },
  avatarSection: {
    alignItems: 'center',
    marginBottom: 30,
  },
  avatar: {
    width: 90,
    height: 90,
    borderRadius: 45,
    marginBottom: 12,
  },
  changePhotoText: {
    fontSize: 15,
    color: '#0F0E17',
    fontWeight: '600',
  },
  formGroup: {
    marginBottom: 20,
  },
  label: {
    fontSize: 14,
    fontWeight: 'bold',
    color: '#333',
    marginBottom: 8,
    paddingLeft: 2,
  },
  input: {
    backgroundColor: 'transparent',
    borderWidth: 1,
    borderColor: '#C4C4C4',
    borderRadius: 12,
    paddingHorizontal: 16,
    paddingVertical: 12,
    minHeight: 48,
    fontSize: 15,
    color: '#000',
  },
  textArea: {
    minHeight: 80,
    paddingTop: 12,
    textAlignVertical: 'top',
  },
});

export default EditProfile;
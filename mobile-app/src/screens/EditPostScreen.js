// EditPostScreen: edit konten feeds/forum milik sendiri.
// Submit via multipart + spoofing `_method=PUT` karena PUT JSON tidak bisa kirim file.
// Gambar opsional: kosong = pertahankan gambar lama. Params: { contentType, postId }

import React, { useContext, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import Icon from 'react-native-vector-icons/Ionicons';
import Toast from 'react-native-toast-message';
import { AuthContext } from '../AuthProvider';
import { apiFetch, apiUpload } from '../utils/api';
import { pickImage } from '../utils/imagePicker';
import { resolveMediaUrl } from '../utils/media';

const EditPostScreen = ({ route, navigation }) => {
  const { contentType, postId } = route.params; // 'feeds' | 'forums'
  const { token } = useContext(AuthContext);

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [title, setTitle] = useState('');
  const [content, setContent] = useState('');
  const [currentMedia, setCurrentMedia] = useState(null); // URL gambar lama (preview)
  const [newMedia, setNewMedia] = useState(null); // asset lokal hasil picker

  const isForum = contentType === 'forums';
  const endpoint = isForum ? 'forum' : 'feeds';

  // Ambil detail by ID agar post lama di luar halaman pertama tetap bisa diedit
  useEffect(() => {
    let active = true;
    const load = async () => {
      const { ok, data } = await apiFetch(`/api/${endpoint}/${postId}`, { token });
      if (!active) {return;}
      const post = data?.data || data;
      if (!ok || !post || String(post.id) !== String(postId)) {
        Toast.show({
          type: 'error', position: 'top',
          text1: 'Gagal memuat konten',
          text2: data?.message || data?.error || 'Konten tidak ditemukan.',
        });
        navigation.goBack();
        return;
      }
      setTitle(post.title || '');
      setContent(post.content || post.text || '');
      setCurrentMedia(post.media || null);
      setLoading(false);
    };
    load().catch(() => {
      if (!active) {return;}
      Toast.show({ type: 'error', text1: 'Gagal memuat konten', text2: 'Tidak bisa menghubungi server.' });
      navigation.goBack();
    });
    return () => { active = false; };
  }, [endpoint, postId, token, navigation]);

  const handlePickSource = async (source) => {
    try {
      const asset = await pickImage(source);
      if (asset) {
        setNewMedia(asset);
      } else {
        Toast.show({ type: 'info', text1: 'Tidak ada gambar yang dipilih' });
      }
    } catch (error) {
      Toast.show({ type: 'error', text1: 'Gagal memilih gambar', text2: error.message });
    }
  };

  const handlePickImage = () => {
    Alert.alert('Ganti gambar', 'Pilih sumber gambar', [
      { text: 'Kamera', onPress: () => handlePickSource('camera') },
      { text: 'Galeri', onPress: () => handlePickSource('gallery') },
      { text: 'Batal', style: 'cancel' },
    ]);
  };

  const handleSave = async () => {
    if (!title.trim() || !content.trim()) {
      Toast.show({ type: 'error', text1: 'Judul dan isi wajib diisi' });
      return;
    }

    const formData = new FormData();
    // Method spoofing: multipart tidak bisa dikirim via PUT di banyak runtime RN
    formData.append('_method', 'PUT');
    formData.append('title', title);
    formData.append('content', content);
    if (newMedia) {
      formData.append('media', {
        uri: newMedia.uri,
        type: newMedia.type || 'image/jpeg',
        name: newMedia.fileName || 'upload.jpg',
      });
    }
    // Tanpa media baru -> gambar lama dipertahankan server-side

    setSaving(true);
    try {
      const { ok, data } = await apiUpload(`/api/${endpoint}/${postId}`, { token, formData });
      if (!ok) {
        const message = data?.message || data?.error
          || (data?.errors ? Object.values(data.errors).flat().join(', ') : 'Coba lagi.');
        Toast.show({ type: 'error', text1: 'Gagal menyimpan', text2: message });
        return;
      }
      Toast.show({ type: 'success', text1: 'Perubahan disimpan' });
      navigation.goBack();
    } catch (error) {
      console.error('Error updating post:', error);
      Toast.show({ type: 'error', text1: 'Gagal menyimpan', text2: 'Tidak bisa menghubungi server.' });
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return (
      <View style={styles.loaderContainer}>
        <ActivityIndicator size="large" color="#0F0E17" />
      </View>
    );
  }

  const previewUri = newMedia?.uri || resolveMediaUrl(currentMedia);

  return (
    <SafeAreaView style={styles.safeArea}>
      <View style={styles.topBar}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.topBarButton}>
          <Icon name="close-outline" size={26} color="#0F0E17" />
        </TouchableOpacity>
        <Text style={styles.topBarTitle}>Edit {isForum ? 'Diskusi' : 'Feed'}</Text>
        <TouchableOpacity onPress={handleSave} disabled={saving} style={styles.saveButton}>
          {saving
            ? <ActivityIndicator size="small" color="#FFF" />
            : <Text style={styles.saveButtonText}>Simpan</Text>}
        </TouchableOpacity>
      </View>

      <ScrollView contentContainerStyle={styles.scrollContainer} keyboardShouldPersistTaps="handled">
        <Text style={styles.label}>Judul</Text>
        <TextInput
          style={styles.input}
          placeholder="Judul konten..."
          placeholderTextColor="#999"
          value={title}
          onChangeText={setTitle}
        />

        <Text style={styles.label}>Isi</Text>
        <TextInput
          style={[styles.input, styles.textArea]}
          placeholder="Tulis isi konten di sini..."
          placeholderTextColor="#999"
          value={content}
          onChangeText={setContent}
          multiline
          numberOfLines={6}
          textAlignVertical="top"
        />

        <Text style={styles.label}>Gambar</Text>
        {previewUri ? (
          <Image source={{ uri: previewUri }} style={styles.imagePreview} />
        ) : (
          <Text style={styles.noMediaText}>
            {isForum ? 'Tidak ada gambar (opsional untuk diskusi).' : 'Tidak ada gambar.'}
          </Text>
        )}
        <TouchableOpacity onPress={handlePickImage} style={styles.changeMediaLink}>
          <Text style={styles.changeMediaText}>
            {newMedia ? 'Pilih ulang gambar' : 'Ganti gambar'}
          </Text>
        </TouchableOpacity>

        <Text style={styles.hint}>
          Sentiment & tags akan dihitung ulang otomatis oleh server setelah isi berubah.
        </Text>
      </ScrollView>
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: '#D9D9D9' },
  loaderContainer: { flex: 1, justifyContent: 'center', alignItems: 'center' },

  topBar: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingHorizontal: 16, paddingVertical: 12,
  },
  topBarButton: { padding: 6 },
  topBarTitle: { fontSize: 18, fontWeight: 'bold', color: '#0F0E17' },
  saveButton: {
    backgroundColor: '#0F0E17', paddingVertical: 8, paddingHorizontal: 18,
    borderRadius: 20, minWidth: 80, alignItems: 'center',
  },
  saveButtonText: { color: '#FFF', fontWeight: 'bold', fontSize: 14 },

  scrollContainer: { paddingHorizontal: 20, paddingBottom: 40 },
  label: { fontSize: 14, fontWeight: 'bold', color: '#333', marginBottom: 6, marginTop: 12 },
  input: {
    width: '100%', borderColor: '#C4C4C4', borderWidth: 1, borderRadius: 8,
    paddingHorizontal: 12, paddingVertical: 10, marginBottom: 8,
    backgroundColor: '#FFF', color: '#000', minHeight: 46,
  },
  textArea: { minHeight: 120, paddingTop: 12, textAlignVertical: 'top' },

  imagePreview: {
    width: '100%', height: 200, borderRadius: 12, marginTop: 6, resizeMode: 'cover',
  },
  noMediaText: { color: '#666', fontStyle: 'italic', marginTop: 6 },
  changeMediaLink: { marginTop: 14, alignSelf: 'center' },
  changeMediaText: { color: '#444', textDecorationLine: 'underline', fontSize: 14 },
  hint: { color: '#666', fontSize: 12, marginTop: 20, textAlign: 'center' },
});

export default EditPostScreen;

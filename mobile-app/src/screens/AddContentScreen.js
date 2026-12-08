import React, { useContext, useState } from 'react';
import { View, Text, StyleSheet, TouchableOpacity, Modal, TextInput, Image, ScrollView, SafeAreaView, ActivityIndicator } from 'react-native';
import Icon from 'react-native-vector-icons/Ionicons';
import Toast from 'react-native-toast-message';
import { AuthContext, ROLE_USER } from '../AuthProvider';
import { API_BASE_URL } from '../utils/api';
import { pickImage } from '../utils/imagePicker';

const AddContentScreen = () => {
  // Modal/UI states
  const [choiceModalVisible, setChoiceModalVisible] = useState(true);
  const [contentType, setContentType] = useState(null); // 'feeds' or 'forums'
  const [mediaStep, setMediaStep] = useState(false); // show camera/gallery options

  // Form fields
  const [title, setTitle] = useState('');
  const [content, setContent] = useState('');
  const [media, setMedia] = useState(null);
  // Forum: user sengaja lanjut tanpa gambar
  const [skipMedia, setSkipMedia] = useState(false);
  const [loading, setLoading] = useState(false);
  const { token, rolesId } = useContext(AuthContext);

  // Sama seperti tab Forum: user biasa tidak boleh post ke forum
  const canPostToForum = rolesId !== null && rolesId !== ROLE_USER;

  const handlePickImage = async (source) => {
    try {
      const asset = await pickImage(source);
      if (!asset) {
        Toast.show({ type: 'info', text1: 'Tidak ada gambar yang dipilih' });
        return;
      }
      setMedia(asset.uri);
      resetModalState();
    } catch (error) {
      Toast.show({ type: 'error', text1: 'Gagal memilih gambar', text2: error.message });
    }
  };

  const handleLaunchCamera = () => handlePickImage('camera');
  const handleLaunchGallery = () => handlePickImage('gallery');

  const resetModalState = () => {
    setChoiceModalVisible(false);
    setMediaStep(false);
  };

  const handleCancelAll = () => {
    resetModalState();
    setContentType(null);
    setSkipMedia(false);
  };

  const handleSubmit = async () => {
    // Gambar wajib untuk feeds, opsional untuk forum (aturan StoreFeedsRequest/StoreForumRequest)
    const isForum = contentType === 'forums';

    if (!title || !content || (!isForum && !media)) {
      Toast.show({ type: 'error', text1: 'All fields are required' });
      return;
    }

    const formData = new FormData();
    formData.append('title', title);
    formData.append('content', content);
    if (media) {
      formData.append('media', {
        uri: media,
        type: 'image/jpeg',
        name: 'upload.jpg',
      });
    }

    const endpoint = isForum ? 'forum' : 'feeds';

    // Base URL sentral di utils/api.js; kalau host pindah, ubah di sana saja
    const url = `${API_BASE_URL}/api/${endpoint}`;

    try {
      setLoading(true);
      // fetch, bukan axios: axios 1.x di RN gagal kirim FormData ("Network Error").
      // Content-Type sengaja kosong agar RN menambahkan boundary multipart sendiri.
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
        body: formData,
      });

      const result = await response.json().catch(() => null);

      if (!response.ok) {
        const message =
          result?.message ||
          result?.error ||
          (result?.errors ? Object.values(result.errors).flat().join(', ') : `HTTP ${response.status}`);
        console.error(`Upload failed (HTTP ${response.status}) at ${url}:`, result);
        Toast.show({ type: 'error', text1: 'Upload Failed', text2: message });
        return;
      }

      Toast.show({ type: 'success', text1: 'Posted Successfully!' });
      setTitle('');
      setContent('');
      setMedia(null);
      setSkipMedia(false);
      setContentType(null);
      setChoiceModalVisible(true); // buka kembali selector untuk upload berikutnya
    } catch (error) {
      console.error(`Upload could not reach ${url}:`, error.message);
      Toast.show({ type: 'error', text1: 'Upload Failed', text2: 'Tidak bisa menghubungi server.' });
    } finally {
      setLoading(false);
    }
  };

  return (
    <SafeAreaView style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.scrollContainer} keyboardShouldPersistTaps="handled">
        
        {/* Form muncul setelah media dipilih */}
        {contentType && (media || skipMedia) ? (
          <View style={styles.formContainer}>
            <Text style={styles.formHeading}>
              Create New {contentType === 'forums' ? 'Forum Post' : 'Feed Post'}
            </Text>
            
            {media && <Image source={{ uri: media }} style={styles.imagePreview} />}
            
            <Text style={styles.label}>Title</Text>
            <TextInput 
              style={styles.input} 
              placeholder="Enter context title..." 
              value={title} 
              onChangeText={setTitle} 
            />

            <Text style={styles.label}>Content Body</Text>
            <TextInput 
              style={[styles.input, styles.textArea]} 
              placeholder="Write your content details here..." 
              value={content} 
              onChangeText={setContent} 
              multiline 
              numberOfLines={4}
            />

            <View style={styles.buttonSpacing}>
              <TouchableOpacity
                style={[styles.publishButton, loading ? styles.publishButtonDisabled : null]}
                onPress={handleSubmit}
                disabled={loading}
                activeOpacity={0.8}
              >
                {loading ? (
                  <>
                    <ActivityIndicator size="small" color="#fff" style={{ marginRight: 8 }} />
                    <Text style={styles.publishButtonText}>Posting...</Text>
                  </>
                ) : (
                  <Text style={styles.publishButtonText}>Publish Post</Text>
                )}
              </TouchableOpacity>
            </View>

            <TouchableOpacity 
              onPress={() => setChoiceModalVisible(true)} 
              style={styles.changeMediaLink}
            >
              <Text style={styles.changeMediaText}>Change Target or Media Choice</Text>
            </TouchableOpacity>
          </View>
        ) : (
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyText}>No destination content type selected.</Text>
            <TouchableOpacity style={styles.reopenButton} onPress={() => setChoiceModalVisible(true)}>
              <Text style={styles.reopenButtonText}>Choose Content Destination</Text>
            </TouchableOpacity>
          </View>
        )}

        {/* Modal pilih tujuan & sumber foto */}
        <Modal visible={choiceModalVisible} animationType="fade" transparent={true}>
          <View style={styles.modalOverlay}>
            <View style={styles.modalContainer}>
              
              {/* STEP 1: pilih Feed vs Forum */}
              {!mediaStep ? (
                <>
                  <Text style={styles.modalTitle}>Select Destination</Text>
                  <Text style={styles.modalSubtitle}>Where would you like to submit this entry?</Text>
                  
                  <TouchableOpacity 
                    style={styles.choiceOptionButton} 
                    onPress={() => { setContentType('feeds'); setSkipMedia(false); setMediaStep(true); }}
                  >
                    <Icon name="newspaper-outline" size={22} color="#0F0E17" />
                    <Text style={styles.choiceOptionText}>Publish to Feeds</Text>
                  </TouchableOpacity>

                  {canPostToForum && (
                    <TouchableOpacity
                      style={styles.choiceOptionButton}
                      onPress={() => { setContentType('forums'); setSkipMedia(false); setMediaStep(true); }}
                    >
                      <Icon name="chatbubbles-outline" size={22} color="#0F0E17" />
                      <Text style={styles.choiceOptionText}>Publish to Forum</Text>
                    </TouchableOpacity>
                  )}
                </>
              ) : (
                /* STEP 2: pilih kamera vs galeri */
                <>
                  <Text style={styles.modalTitle}>Attach Media File</Text>
                  <Text style={styles.modalSubtitle}>Select an acquisition pathway for photo uploads</Text>
                  
                  <TouchableOpacity style={styles.choiceOptionButton} onPress={handleLaunchCamera}>
                    <Icon name="camera-outline" size={22} color="#0F0E17" />
                    <Text style={styles.choiceOptionText}>Open Device Camera</Text>
                  </TouchableOpacity>

                  <TouchableOpacity style={styles.choiceOptionButton} onPress={handleLaunchGallery}>
                    <Icon name="folder-open-outline" size={22} color="#0F0E17" />
                    <Text style={styles.choiceOptionText}>Open Local Storage Folder</Text>
                  </TouchableOpacity>

                  {/* Forum boleh teks saja */}
                  {contentType === 'forums' && (
                    <TouchableOpacity
                      style={styles.choiceOptionButton}
                      onPress={() => { setSkipMedia(true); resetModalState(); }}
                    >
                      <Icon name="document-text-outline" size={22} color="#0F0E17" />
                      <Text style={styles.choiceOptionText}>Continue Without Image</Text>
                    </TouchableOpacity>
                  )}

                  <TouchableOpacity style={styles.backLink} onPress={() => setMediaStep(false)}>
                    <Text style={styles.backLinkText}>← Go Back to Type Choice</Text>
                  </TouchableOpacity>
                </>
              )}

              <TouchableOpacity onPress={handleCancelAll} style={styles.closeButton}>
                <Text style={styles.closeButtonText}>Cancel</Text>
              </TouchableOpacity>
            </View>
          </View>
        </Modal>

        <TouchableOpacity style={styles.fab} onPress={() => setChoiceModalVisible(true)}>
          <Icon name="add" size={28} color="white" />
        </TouchableOpacity>
      </ScrollView>
      <Toast />
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: { 
    flex: 1, 
    backgroundColor: '#D9D9D9' 
  },
  scrollContainer: { 
    flexGrow: 1,
    paddingBottom: 60 
  },
  formContainer: { 
    padding: 24, 
    width: '100%' 
  },
  formHeading: { 
    fontSize: 22, 
    fontWeight: 'bold', 
    color: '#000', 
    marginBottom: 20 
  },
  label: { 
    fontSize: 14, 
    fontWeight: 'bold', 
    color: '#333', 
    marginBottom: 6, 
    marginTop: 10 
  },
  input: { 
    width: '100%', 
    height: 46, 
    borderColor: '#C4C4C4', 
    borderWidth: 1, 
    marginBottom: 12, 
    paddingHorizontal: 12, 
    borderRadius: 8, 
    color: '#000', 
    backgroundColor: '#FFF' 
  },
  textArea: { 
    height: 100, 
    paddingTop: 12, 
    textAlignVertical: 'top' 
  },
  imagePreview: { 
    width: '100%', 
    height: 200, 
    borderRadius: 12, 
    marginBottom: 15,
    resizeMode: 'cover' 
  },
  buttonSpacing: { 
    marginTop: 15 
  },
  changeMediaLink: { 
    marginTop: 20, 
    alignSelf: 'center' 
  },
  changeMediaText: { 
    color: '#444', 
    textDecorationLine: 'underline', 
    fontSize: 14 
  },
  emptyContainer: { 
    flex: 1, 
    justifyContent: 'center', 
    alignItems: 'center', 
    paddingTop: 100 
  },
  emptyText: { 
    fontSize: 16, 
    color: '#666', 
    marginBottom: 15 
  },
  reopenButton: { 
    backgroundColor: '#0F0E17', 
    paddingVertical: 12, 
    paddingHorizontal: 20, 
    borderRadius: 8 
  },
  reopenButtonText: { 
    color: '#FFF', 
    fontWeight: 'bold' 
  },
  fab: { 
    position: 'absolute', 
    bottom: 20, 
    right: 20, 
    backgroundColor: '#0F0E17', 
    borderRadius: 30, 
    width: 60, 
    height: 60, 
    justifyContent: 'center', 
    alignItems: 'center', 
    elevation: 5,
    zIndex: 99
  },
  modalOverlay: { 
    flex: 1, 
    justifyContent: 'center', 
    alignItems: 'center', 
    backgroundColor: 'rgba(0, 0, 0, 0.6)' 
  },
  modalContainer: { 
    backgroundColor: 'white', 
    padding: 24, 
    borderRadius: 16, 
    width: '85%', 
    alignItems: 'center' 
  },
  modalTitle: { 
    fontSize: 20, 
    fontWeight: 'bold', 
    color: '#000', 
    marginBottom: 4 
  },
  modalSubtitle: { 
    fontSize: 13, 
    color: '#666', 
    marginBottom: 20, 
    textAlign: 'center' 
  },
  choiceOptionButton: { 
    flexDirection: 'row', 
    alignItems: 'center', 
    width: '100%', 
    paddingVertical: 14, 
    paddingHorizontal: 16, 
    borderWidth: 1, 
    borderColor: '#E2E8F0', 
    borderRadius: 10, 
    marginBottom: 12,
    backgroundColor: '#FAFAFA'
  },
  choiceOptionText: { 
    fontSize: 15, 
    fontWeight: '600', 
    color: '#0F0E17', 
    marginLeft: 12 
  },
  backLink: { 
    marginTop: 5, 
    marginBottom: 10 
  },
  backLinkText: { 
    color: '#666', 
    fontSize: 14 
  },
  closeButton: { 
    marginTop: 15,
    paddingVertical: 4
  },
  closeButtonText: { 
    color: 'red', 
    fontWeight: 'bold', 
    fontSize: 15 
  },
  publishButton: {
    backgroundColor: '#0F0E17',
    paddingVertical: 12,
    borderRadius: 8,
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'center',
  },
  publishButtonDisabled: {
    backgroundColor: '#6b6b6b',
  },
  publishButtonText: {
    color: '#FFF',
    fontWeight: 'bold',
    fontSize: 16,
  },
});

export default AddContentScreen;
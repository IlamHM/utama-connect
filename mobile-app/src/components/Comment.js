import React, { useState } from 'react';
import { View, Text, TouchableOpacity, StyleSheet } from 'react-native';
import Icon from 'react-native-vector-icons/Ionicons';

const Comment = ({ comment }) => {
  const [isCollapsed, setIsCollapsed] = useState(true); // collapse/expand toggle

  return (
    <View style={styles.commentContainer}>
      <TouchableOpacity onPress={() => setIsCollapsed(!isCollapsed)}>
        <View style={styles.commentHeader}>
          <Text style={styles.commentAuthor}>{comment.author}</Text>
          <Icon
            name={isCollapsed ? 'chevron-down' : 'chevron-up'}
            size={20}
            color="#666"
          />
        </View>
      </TouchableOpacity>
      {!isCollapsed && (
        <View style={styles.commentContent}>
          <Text style={styles.commentText}>{comment.text}</Text>
          <Text style={styles.commentTime}>{comment.time}</Text>
        </View>
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  commentContainer: {
    marginBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#eee',
    paddingBottom: 10,
  },
  commentHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  commentAuthor: {
    fontWeight: 'bold',
  },
  commentContent: {
    marginTop: 10,
  },
  commentText: {
    color: '#333',
  },
  commentTime: {
    fontSize: 12,
    color: '#666',
    marginTop: 5,
  },
});

export default Comment;
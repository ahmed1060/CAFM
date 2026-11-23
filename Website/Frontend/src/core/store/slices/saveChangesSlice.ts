import { createSlice } from "@reduxjs/toolkit";

export const saveChangesSlice = createSlice({
  name: "saveChanges",
  initialState: {
    isSubmitting: false,
  },
  reducers: {
    setIsSubmitting: (state, action) => {
      state.isSubmitting = action.payload;
    },
  },
});

export const { setIsSubmitting } = saveChangesSlice.actions;
export default saveChangesSlice.reducer;

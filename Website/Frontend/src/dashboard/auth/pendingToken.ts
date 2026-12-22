const pendingTokenKey = "two_factor_pending_token";

export const getPendingToken = () => sessionStorage.getItem(pendingTokenKey);
export const setPendingToken = (token: string) => sessionStorage.setItem(pendingTokenKey, token);
export const clearPendingToken = () => sessionStorage.removeItem(pendingTokenKey);

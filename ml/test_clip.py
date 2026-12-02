
from pathlib import Path

import torch
import open_clip
from PIL import Image


# FindWear project directory
BASE_DIR = Path(__file__).resolve().parent.parent

IMAGE_DIR = BASE_DIR / "uploads" / "products"
CACHE_DIR = BASE_DIR / "model_cache"

CACHE_DIR.mkdir(parents=True, exist_ok=True)

# Use CPU for model inference
DEVICE = "cpu"

# Limit CPU threads
torch.set_num_threads(2)

# Find available product photographs
images = sorted(IMAGE_DIR.glob("*.jpg"))

if not images:
    raise SystemExit("No product images found.")

image_path = images[0]

print("=" * 50)
print("FindWear - CLIP Model Test")
print("=" * 50)

print("Device:", DEVICE)
print("Selected image:", image_path.name)

# Load pretrained CLIP model
print("\nLoading CLIP model...")

model, _, preprocess = open_clip.create_model_and_transforms(
    "ViT-B-32-quickgelu",
    pretrained="openai",
    device=DEVICE,
    cache_dir=str(CACHE_DIR)
)

model.eval()

print("CLIP model loaded successfully.")

# Open and preprocess product image
with Image.open(image_path) as original_image:
    image = original_image.convert("RGB")

print("\nOriginal image size:", image.size)

image_tensor = preprocess(image).unsqueeze(0).to(DEVICE)

print("Preprocessed tensor shape:", image_tensor.shape)

# Generate image embedding
print("\nGenerating image embedding...")

with torch.inference_mode():

    embedding = model.encode_image(image_tensor)

    # Normalize embedding
    embedding = torch.nn.functional.normalize(
        embedding,
        p=2,
        dim=-1
    )

# Convert tensor into NumPy array
embedding_array = embedding.cpu().numpy()

print("\nEmbedding generated successfully!")

print("Embedding shape:", embedding_array.shape)

print("Embedding dimensions:", embedding_array.shape[1])

print("\nFirst 10 embedding values:")
print(embedding_array[0][:10])

print("\nEmbedding norm:", embedding.norm().item())

print("\nCLIP TEST COMPLETED SUCCESSFULLY")
